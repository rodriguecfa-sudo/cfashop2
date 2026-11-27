<?php
/**
 * CFA SHOP - Envoi d'e-mails (SMTP ou mail()) et notifications de commande.
 * Aucune bibliothèque externe : fonctionne sur un hébergement mutualisé standard.
 */

function mail_nettoyer(string $s): string { return trim(str_replace(["\r", "\n", "\0"], ' ', $s)); }

/** URL de base du site (sans slash final). */
function url_site(): string {
    if (SITE_URL !== '') { return rtrim(SITE_URL, '/'); }
    $schema = !empty($_SERVER['HTTPS']) ? 'https' : 'http';
    $hote   = preg_replace('/[^A-Za-z0-9.:\-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    $dossier = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return $schema . '://' . $hote . $dossier;
}

/**
 * Envoie un e-mail texte (UTF-8).
 * @return array{0: bool, 1: string} [succès, message d'erreur]
 */
function envoyer_email(string $a, string $sujet, string $texte, string $repondre_a = ''): array {
    $a = mail_nettoyer($a);
    if (!filter_var($a, FILTER_VALIDATE_EMAIL)) { return [false, 'Adresse destinataire invalide.']; }

    $de      = mail_nettoyer(MAIL_FROM);
    $domaine = substr((string)strrchr($de, '@'), 1) ?: 'localhost';
    $sujetEnc = '=?UTF-8?B?' . base64_encode(mail_nettoyer($sujet)) . '?=';

    $entetes = [
        'From: =?UTF-8?B?' . base64_encode(mail_nettoyer(MAIL_FROM_NAME)) . '?= <' . $de . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    $repondre_a = mail_nettoyer($repondre_a);
    if ($repondre_a !== '' && filter_var($repondre_a, FILTER_VALIDATE_EMAIL)) { $entetes[] = 'Reply-To: <' . $repondre_a . '>'; }
    $corps = chunk_split(base64_encode($texte), 76, "\r\n");

    if (SMTP_HOST === '') {                         // fonction mail() de PHP
        $ok = @mail($a, $sujetEnc, $corps, implode("\r\n", $entetes));
        return $ok ? [true, ''] : [false, "mail() a échoué (souvent bloqué par l'hébergeur) : configurez SMTP dans config_boutique.php."];
    }
    $entetes[] = 'Date: ' . date('r');
    $entetes[] = 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domaine . '>';
    $entetes[] = 'To: <' . $a . '>';
    $entetes[] = 'Subject: ' . $sujetEnc;
    return smtp_envoyer($de, $a, implode("\r\n", $entetes) . "\r\n\r\n" . $corps);
}

/** Client SMTP minimal (AUTH LOGIN, STARTTLS ou SSL). */
function smtp_envoyer(string $de, string $a, string $message): array {
    $schema = SMTP_SECURE === 'ssl' ? 'ssl' : 'tcp';
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $fp = @stream_socket_client($schema . '://' . SMTP_HOST . ':' . (int)SMTP_PORT, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) { return [false, "Connexion SMTP impossible ($errno) : $errstr"]; }
    stream_set_timeout($fp, 15);

    $lire = function () use ($fp): string {
        $rep = '';
        while (($ligne = fgets($fp, 1024)) !== false) {
            $rep .= $ligne;
            if (strlen($ligne) < 4 || $ligne[3] === ' ') { break; }     // dernière ligne d'une réponse multiligne
        }
        return $rep;
    };
    // Envoie une commande (ou rien) et vérifie le code de réponse. Retourne null si OK, sinon le message du serveur.
    $dialogue = function (?string $commande, array $codes) use ($fp, $lire): ?string {
        if ($commande !== null) { fwrite($fp, $commande . "\r\n"); }
        $rep = $lire();
        return in_array((int)substr($rep, 0, 3), $codes, true) ? null : (trim($rep) ?: 'pas de réponse du serveur');
    };

    $hote = preg_replace('/[^A-Za-z0-9.\-]/', '', $_SERVER['SERVER_NAME'] ?? '') ?: 'localhost';
    $erreur = null;

    $etapes = [['connexion', null, [220]], ['EHLO', "EHLO $hote", [250]]];
    if (SMTP_SECURE === 'tls') { $etapes[] = ['STARTTLS', 'STARTTLS', [220]]; }
    foreach ($etapes as [$nom, $cmd, $codes]) {
        if ($err = $dialogue($cmd, $codes)) { $erreur = "$nom : $err"; break; }
    }
    if (!$erreur && SMTP_SECURE === 'tls') {
        if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { $erreur = 'STARTTLS : chiffrement impossible (certificat ou port incorrect)'; }
        elseif ($err = $dialogue("EHLO $hote", [250]))                                   { $erreur = "EHLO (après TLS) : $err"; }
    }
    if (!$erreur && SMTP_USER !== '') {
        foreach ([['AUTH', 'AUTH LOGIN', [334]], ['identifiant', base64_encode(SMTP_USER), [334]], ['mot de passe', base64_encode(SMTP_PASS), [235]]] as [$nom, $cmd, $codes]) {
            if ($err = $dialogue($cmd, $codes)) { $erreur = "$nom : $err"; break; }
        }
    }
    if (!$erreur) {
        foreach ([['MAIL FROM', "MAIL FROM:<$de>", [250]], ['RCPT TO', "RCPT TO:<$a>", [250, 251]], ['DATA', 'DATA', [354]]] as [$nom, $cmd, $codes]) {
            if ($err = $dialogue($cmd, $codes)) { $erreur = "$nom : $err"; break; }
        }
    }
    if (!$erreur) {
        $msg = str_replace("\n", "\r\n", str_replace(["\r\n", "\r"], "\n", $message));
        $msg = preg_replace('/^\./m', '..', $msg);                          // « dot-stuffing » SMTP
        fwrite($fp, $msg . "\r\n.\r\n");
        if ($err = $dialogue(null, [250])) { $erreur = "envoi du message : $err"; }
    }
    if (is_resource($fp)) { @fwrite($fp, "QUIT\r\n"); @fclose($fp); }

    if ($erreur) { error_log('CFASHOP SMTP : ' . $erreur); return [false, $erreur]; }
    return [true, ''];
}

/** Notifie la boutique (français) et le client (langue de la session) d'une nouvelle commande. Ne lève jamais d'exception. */
function notifier_commande(PDO $db, int $id): void {
    try {
        $st = $db->prepare('SELECT c.*, cl.email AS email_client FROM commandes c LEFT JOIN clients cl ON cl.id = c.client_id WHERE c.id = ?');
        $st->execute([$id]);
        $c = $st->fetch();
        if (!$c) { return; }

        $st = $db->prepare('SELECT nom, taille, couleur, prix_unitaire, quantite FROM commande_articles WHERE commande_id = ?');
        $st->execute([$id]);
        $lignes = [];
        foreach ($st->fetchAll() as $l) {
            $opt = libelle_variante($l['taille'], $l['couleur']);
            $lignes[] = '- ' . $l['nom'] . ($opt !== '' ? ' (' . $opt . ')' : '') . ' x' . $l['quantite'] . ' : ' . fcfa($l['prix_unitaire'] * $l['quantite']);
        }
        $liste = implode("\n", $lignes) ?: $c['articles'];
        $total = fcfa($c['total']);

        // 1) Boutique : toujours en français
        $corps = "Nouvelle commande n°$id\n\nClient : {$c['nom_client']}\nWhatsApp / téléphone : {$c['telephone']}\nVille : {$c['ville']}\n\nArticles :\n$liste\n\nTotal : $total\n\n"
               . 'Gérer la commande : ' . url_site() . "/admin_commandes.php?statut=attente\n";
        [$ok, $err] = envoyer_email(ADMIN_EMAIL, "Nouvelle commande n°$id - $total", $corps);
        if (!$ok) { error_log("CFASHOP notification admin commande $id : $err"); }

        // 2) Client : confirmation
        if (!empty($c['email_client'])) {
            $corpsClient = tr('mail_cmd_corps', $c['nom_client'], $id, BOUTIQUE_NOM, $liste, $total, $c['ville'], $c['telephone'], url_site() . '/mes_commandes.php', BOUTIQUE_NOM);
            [$ok, $err] = envoyer_email($c['email_client'], tr('mail_cmd_sujet', $id, BOUTIQUE_NOM), $corpsClient, BOUTIQUE_EMAIL);
            if (!$ok) { error_log("CFASHOP confirmation client commande $id : $err"); }
        }
    } catch (Throwable $e) {
        error_log("CFASHOP notifier_commande $id : " . $e->getMessage());
    }
}
