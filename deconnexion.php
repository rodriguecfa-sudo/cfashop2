<?php
session_start();
$langue = $_SESSION['lang'] ?? 'fr';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

session_start();                       // nouvelle session propre, on garde seulement la langue
session_regenerate_id(true);
$_SESSION['lang'] = in_array($langue, ['fr', 'en'], true) ? $langue : 'fr';

header('Location: acceuilcfa.php');
exit;
