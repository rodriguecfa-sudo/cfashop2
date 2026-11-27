<?php
/**
 * CFA SHOP - Configuration de l'espace administrateur
 * Réutilise config.php du site client (session, base de données, CSRF, langue...).
 */
require_once __DIR__ . '/config.php';

// Clé permettant de créer le TOUT PREMIER compte admin depuis le navigateur (voir creer_admin.php).
// Laissez vide ('') en temps normal : la création via le navigateur est alors désactivée.
const ADMIN_SETUP_KEY = '';

const CATEGORIES_ADMIN = ['homme', 'femme', 'enfants', 'accessoires'];
const STATUTS_FILTRE   = ['attente' => 'En attente', 'confirmee' => 'Confirmée', 'livree' => 'Livrée', 'annulee' => 'Annulée'];
const IMAGE_MAX_OCTETS = 3 * 1024 * 1024;
const ADMIN_INACTIVITE = 7200;           // déconnexion après 2 h sans activité

// ---------- Traductions ----------
$admin_traductions = array_replace_recursive(require __DIR__ . '/admin_lang.php', require __DIR__ . '/admin_lang_vente.php');
function ta(string $cle, ...$args): string {
    global $admin_traductions, $langue_actuelle;
    $s = $admin_traductions[$langue_actuelle][$cle] ?? $admin_traductions['fr'][$cle] ?? $cle;
    return $args ? vsprintf($s, $args) : $s;
}
function tae(string $cle, ...$args): string { return e(ta($cle, ...$args)); }

// ---------- Changement de langue (POST + CSRF), pour toutes les pages admin ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['changer_langue'])) {
    csrf_check();
    if (in_array($_POST['langue'] ?? '', ['fr', 'en'], true)) { $_SESSION['lang'] = $_POST['langue']; }
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: ' . basename($_SERVER['SCRIPT_NAME']) . ($qs !== '' ? '?' . $qs : ''));
    exit;
}

// ---------- Accès ----------
function admin_connecte(): bool { return !empty($_SESSION['admin_connecte']) && $_SESSION['admin_connecte'] === true; }

function admin_deconnecter(): void {
    unset($_SESSION['admin_connecte'], $_SESSION['admin_id'], $_SESSION['admin_identifiant'], $_SESSION['admin_activite']);
    session_regenerate_id(true);
}
function admin_require(): void {
    if (!admin_connecte()) { header('Location: login_admin.php'); exit; }
    if (time() - (int)($_SESSION['admin_activite'] ?? 0) > ADMIN_INACTIVITE) {
        admin_deconnecter();
        header('Location: login_admin.php?expire=1');
        exit;
    }
    $_SESSION['admin_activite'] = time();
}

// ---------- Compteurs (menu latéral) ----------
function admin_compteurs(PDO $db): array {
    $statuts = ['En attente' => 0, 'Confirmée' => 0, 'Livrée' => 0, 'Annulée' => 0];
    foreach ($db->query('SELECT statut, COUNT(*) AS n FROM commandes GROUP BY statut') as $r) {
        if (isset($statuts[$r['statut']])) { $statuts[$r['statut']] = (int)$r['n']; }
    }
    $cats = array_fill_keys(CATEGORIES_ADMIN, 0);
    foreach ($db->query('SELECT categorie, COUNT(*) AS n FROM articles GROUP BY categorie') as $r) {
        if (isset($cats[$r['categorie']])) { $cats[$r['categorie']] = (int)$r['n']; }
    }
    return [$statuts, $cats];
}

// ---------- Statistiques : UNE seule requête groupée (au lieu de 3 requêtes par jour) ----------
function stats_par_jour(PDO $db, int $jours): array {
    $groupe = ['En attente' => 'cours', 'Confirmée' => 'cours', 'Livrée' => 'livrees', 'Annulée' => 'annulees'];
    $debut  = strtotime('-' . ($jours - 1) . ' days');
    $labels = []; $index = [];
    for ($i = 0; $i < $jours; $i++) {
        $ts = strtotime("+$i days", $debut);
        $labels[] = date('d/m', $ts);
        $index[date('Y-m-d', $ts)] = $i;
    }
    $res = [];
    foreach (['cours', 'livrees', 'annulees'] as $g) {
        $res[$g] = ['n' => array_fill(0, $jours, 0), 'ca' => array_fill(0, $jours, 0)];
    }
    $st = $db->prepare('SELECT DATE(date_commande) AS d, statut, COUNT(*) AS n, COALESCE(SUM(total), 0) AS ca
                        FROM commandes WHERE date_commande >= ? GROUP BY DATE(date_commande), statut');
    $st->execute([date('Y-m-d', $debut) . ' 00:00:00']);
    foreach ($st->fetchAll() as $r) {
        if (!isset($index[$r['d']], $groupe[$r['statut']])) { continue; }
        $g = $groupe[$r['statut']]; $i = $index[$r['d']];
        $res[$g]['n'][$i]  += (int)$r['n'];
        $res[$g]['ca'][$i] += (int)$r['ca'];
    }
    return ['labels' => $labels] + $res;
}

// ---------- Images ----------
/** @return array{0: ?string, 1: ?string} [nom de fichier enregistré, clé du message d'erreur] */
function enregistrer_image(array $f): array {
    $code = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) { return [null, 'msg_too_big']; }
    if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) { return [null, 'msg_select_error']; }
    if ($f['size'] > IMAGE_MAX_OCTETS) { return [null, 'msg_too_big']; }

    $info  = @getimagesize($f['tmp_name']);                       // vérifie le CONTENU, pas seulement l'extension
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) { return [null, 'msg_format_error']; }

    $dossier = __DIR__ . '/uploads';
    if (!is_dir($dossier) && !mkdir($dossier, 0755, true)) { return [null, 'msg_moved_error']; }
    $nom = bin2hex(random_bytes(16)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], $dossier . '/' . $nom)) { return [null, 'msg_moved_error']; }
    return [$nom, null];
}
function supprimer_image(string $nom): void {
    $nom = basename($nom);                                        // empêche toute sortie du dossier uploads
    $chemin = __DIR__ . '/uploads/' . $nom;
    if ($nom !== '' && is_file($chemin)) { @unlink($chemin); }
}


// ---------- Variantes (tailles / couleurs / stock) ----------
/** @return array{0: array, 1: ?string, 2: array} [variantes valides, clé d'erreur, lignes brutes pour réaffichage] */
function lire_variantes(): array {
    $t = $_POST['var_taille'] ?? []; $c = $_POST['var_couleur'] ?? []; $s = $_POST['var_stock'] ?? [];
    if (!is_array($t) || !is_array($c) || !is_array($s)) { return [[], 'msg_var_empty', []]; }
    $valides = []; $brutes = []; $erreur = null;
    $n = min(count($t), 100);
    for ($i = 0; $i < $n; $i++) {
        $taille = trim((string)($t[$i] ?? '')); $couleur = trim((string)($c[$i] ?? '')); $stockBrut = trim((string)($s[$i] ?? ''));
        if ($taille === '' && $couleur === '' && $stockBrut === '') { continue; }
        $brutes[] = [$taille, $couleur, $stockBrut];
        if (mb_strlen($taille) > 30 || mb_strlen($couleur) > 40) { $erreur ??= 'msg_var_long'; continue; }
        $stock = filter_var($stockBrut, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
        if ($stock === false) { $erreur ??= 'msg_stock_error'; continue; }
        $cle = mb_strtolower($taille) . '|' . mb_strtolower($couleur);
        if (isset($valides[$cle])) { $erreur ??= 'msg_var_dup'; continue; }
        $valides[$cle] = ['taille' => $taille, 'couleur' => $couleur, 'stock' => $stock];
    }
    if (!$erreur && !$valides) { $erreur = 'msg_var_empty'; }
    return [array_values($valides), $erreur, $brutes];
}

/** Aligne les variantes en base sur la liste soumise (mise à jour, ajout, suppression). À appeler dans une transaction. */
function synchroniser_variantes(PDO $db, int $articleId, array $variantes): void {
    $st = $db->prepare('SELECT id, taille, couleur FROM article_variantes WHERE article_id = ?');
    $st->execute([$articleId]);
    $existantes = [];
    foreach ($st->fetchAll() as $r) { $existantes[mb_strtolower($r['taille']) . '|' . mb_strtolower($r['couleur'])] = (int)$r['id']; }

    $maj = $db->prepare('UPDATE article_variantes SET taille = ?, couleur = ?, stock = ? WHERE id = ?');
    $ins = $db->prepare('INSERT INTO article_variantes (article_id, taille, couleur, stock) VALUES (?,?,?,?)');
    $garder = [];
    foreach ($variantes as $v) {
        $cle = mb_strtolower($v['taille']) . '|' . mb_strtolower($v['couleur']);
        if (isset($existantes[$cle])) { $maj->execute([$v['taille'], $v['couleur'], $v['stock'], $existantes[$cle]]); $garder[] = $existantes[$cle]; }
        else                          { $ins->execute([$articleId, $v['taille'], $v['couleur'], $v['stock']]); }
    }
    $sup = $db->prepare('DELETE FROM article_variantes WHERE id = ?');
    foreach ($existantes as $id) { if (!in_array($id, $garder, true)) { $sup->execute([$id]); } }
}
