<?php
require_once __DIR__ . '/config.php';

if (isset($_GET['lang']) && in_array($_GET['lang'], ['fr', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
header('Location: ' . url_retour());   // uniquement vers une page de ce site
exit;
