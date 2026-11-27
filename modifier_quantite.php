<?php
require_once __DIR__ . '/config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $vid    = (int)($_POST['id'] ?? 0);                 // identifiant de la variante (taille / couleur)
    $action = $_POST['action'] ?? '';

    if (isset($_SESSION['cart'][$vid])) {
        $q = (int)$_SESSION['cart'][$vid]['quantite'];
        if ($action === 'plus') {
            $st = $db->prepare('SELECT stock FROM article_variantes WHERE id = ?');
            $st->execute([$vid]);
            $stock = (int)$st->fetchColumn();
            $q = min(MAX_QTE, $stock, $q + 1);
        } elseif ($action === 'moins')     { $q--; }
        elseif ($action === 'supprimer')   { $q = 0; }

        if ($q <= 0) { unset($_SESSION['cart'][$vid]); }
        else         { $_SESSION['cart'][$vid]['quantite'] = $q; }
    }
}
header('Location: panier.php');
exit;
