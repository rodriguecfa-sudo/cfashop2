<?php
/**
 * CFA SHOP - Configuration centrale
 * À inclure en PREMIER dans chaque page :  require_once __DIR__ . '/config.php';
 * (pas de balise de fermeture ?> dans les fichiers PHP purs)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}
date_default_timezone_set('Africa/Douala');

// ---------- Réglages ----------
const APP_DEBUG    = false;              // true UNIQUEMENT en local : affiche le code de réinitialisation à l'écran
const WHATSAPP_NUM = '237695509631';
const MAX_QTE      = 20;                 // quantité maximale par article
const STOCK_BAS    = 3;                  // seuil « stock faible » (admin)

require_once __DIR__ . '/config_boutique.php';
require_once __DIR__ . '/mailer.php';

const VILLES_CAMEROUN = [
    'BAFOUSSAM', 'DOUALA', 'YAOUNDÉ', 'GAROUA', 'BAMENDA', 'MAROUA', 'NGAOUNDÉRÉ',
    'BERTOUA', 'BUEA', 'EBOLOWA', 'KRIBI', 'DSCHANG', 'FOUMBAN', 'EDÉA', 'KUMBA',
    'LIMBE', 'MBALMAYO', 'YAGOUA', 'BAGANGTÉ',
];

// ---------- Base de données ----------
// En production : créez un utilisateur MySQL dédié (pas root) et définissez DB_USER / DB_PASS
// dans les variables d'environnement de l'hébergeur, ou modifiez les valeurs par défaut ci-dessous.
$DB_HOST = getenv('DB_HOST') ?: 'localhost';
$DB_NAME = getenv('DB_NAME') ?: 'cfashop';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

try {
    $db = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $db->exec("SET time_zone = '+01:00'");
} catch (PDOException $e) {
    error_log('CFASHOP DB : ' . $e->getMessage());
    http_response_code(500);
    exit('Service momentanément indisponible. / Service temporarily unavailable.');
}

// ---------- Langue ----------
if (!in_array($_SESSION['lang'] ?? '', ['fr', 'en'], true)) {
    $_SESSION['lang'] = 'fr';
}
$langue_actuelle = $_SESSION['lang'];
$lang = array_merge(
    require __DIR__ . '/lang/fr.php',
    require __DIR__ . '/lang/fr_vente.php',                  // repli : jamais de clé manquante
    require __DIR__ . '/lang/' . $langue_actuelle . '.php',
    require __DIR__ . '/lang/' . $langue_actuelle . '_vente.php'
);

// ---------- Fonctions utilitaires ----------
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/** Texte traduit brut (pour les attributs, e-mails, URL). Accepte des arguments sprintf. */
function tr(string $cle, ...$args): string {
    global $lang;
    $s = $lang[$cle] ?? $cle;
    return $args ? vsprintf($s, $args) : $s;
}
/** Texte traduit échappé pour affichage HTML. */
function t(string $cle, ...$args): string { return e(tr($cle, ...$args)); }

function fcfa($n): string { return number_format((int)$n, 0, ',', ' ') . ' FCFA'; }

function require_login(): void {
    if (empty($_SESSION['client_id'])) { header('Location: connexion.php'); exit; }
}
function filtrerLien(string $page): string {
    return empty($_SESSION['client_id']) ? 'connexion.php' : $page;
}

/** URL de retour, uniquement si elle appartient à ce site (évite les redirections vers un site tiers). */
function url_retour(string $defaut = 'acceuilcfa.php'): string {
    $ref  = $_SERVER['HTTP_REFERER'] ?? '';
    $hote = parse_url($ref, PHP_URL_HOST);
    $moi  = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
    return ($hote && strcasecmp($hote, $moi) === 0) ? $ref : $defaut;
}

// ----- CSRF -----
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
    if (!$ok) { http_response_code(419); exit(t('erreur_csrf')); }
}

// ----- Messages flash -----
function flash(string $type, string $message): void { $_SESSION['flash'] = [$type, $message]; }
function flash_html(string $style = 'tw'): string {
    if (empty($_SESSION['flash'])) { return ''; }
    [$type, $msg] = $_SESSION['flash'];
    unset($_SESSION['flash']);
    if ($style === 'bs') {
        return '<div class="alert alert-' . ($type === 'ok' ? 'success' : 'danger') . ' small" role="alert">' . e($msg) . '</div>';
    }
    $c = $type === 'ok' ? 'bg-green-950 text-green-400 border-green-800' : 'bg-red-950 text-red-400 border-red-800';
    return '<div class="p-3 mb-4 rounded-lg border text-sm font-semibold ' . $c . '">' . e($msg) . '</div>';
}

// ----- Limitation d'essais (par session) -----
function limite_atteinte(string $cle, int $max, int $delai): bool {
    $maintenant = time();
    $liste = array_filter($_SESSION['lim'][$cle] ?? [], fn($t) => $t > $maintenant - $delai);
    $_SESSION['lim'][$cle] = array_values($liste);
    return count($liste) >= $max;
}
function limite_noter(string $cle): void { $_SESSION['lim'][$cle][] = time(); }

// ----- Validation -----
function normaliser_telephone(string $t): string {
    $d = preg_replace('/\D+/', '', $t);
    if (strlen($d) === 12 && strpos($d, '237') === 0) { $d = substr($d, 3); }
    elseif (strlen($d) === 10 && $d[0] === '0')       { $d = substr($d, 1); }
    return $d;
}
function telephone_valide(string $t): bool { return (bool)preg_match('/^[26][0-9]{8}$/', $t); }
function mdp_valide(string $m): bool {
    return (bool)preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $m);
}

// ----- Panier : la session ne garde que {id_variante => quantité} ; prix et stock viennent toujours de la base -----
function libelle_variante(string $taille, string $couleur): string {
    return trim($taille . ($taille !== '' && $couleur !== '' ? ' · ' : '') . $couleur);
}
function panier_nombre(): int {
    $n = 0;
    foreach ($_SESSION['cart'] ?? [] as $l) { $n += (int)($l['quantite'] ?? 0); }
    return $n;
}
/** @return array{0: array, 1: int} [lignes, total] ; chaque ligne : variante_id, id (article), nom, prix, image, taille, couleur, stock, quantite, sous_total, stock_ok */
function panier_lignes(PDO $db): array {
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) { return [[], 0]; }
    $ids = array_map('intval', array_keys($cart));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $st  = $db->prepare("SELECT v.id AS variante_id, v.taille, v.couleur, v.stock, a.id, a.nom, a.prix, a.image
                         FROM article_variantes v JOIN articles a ON a.id = v.article_id WHERE v.id IN ($in) ORDER BY a.id, v.id");
    $st->execute($ids);
    $lignes = []; $total = 0; $trouves = [];
    foreach ($st->fetchAll() as $r) {
        $q = max(1, (int)$cart[$r['variante_id']]['quantite']);
        $r['quantite']   = $q;
        $r['sous_total'] = $r['prix'] * $q;
        $r['stock_ok']   = (int)$r['stock'] >= $q;
        $total += $r['sous_total'];
        $lignes[] = $r;
        $trouves[] = (int)$r['variante_id'];
    }
    foreach ($ids as $id) {                       // variante ou article supprimé de la boutique : retiré du panier
        if (!in_array($id, $trouves, true)) { unset($_SESSION['cart'][$id]); }
    }
    return [$lignes, $total];
}
/** Remet en stock les articles d'une commande annulée (à appeler dans la même transaction que le changement de statut). */
function restocker_commande(PDO $db, int $id_commande): void {
    $db->prepare('UPDATE article_variantes v JOIN commande_articles ca ON ca.variante_id = v.id SET v.stock = v.stock + ca.quantite WHERE ca.commande_id = ?')
       ->execute([$id_commande]);
}
