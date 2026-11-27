<?php
require_once __DIR__ . '/config.php';
require_login();

// L'ajout se fait uniquement en POST depuis la fiche article (taille / couleur choisies)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $vid = (int)($_POST['variante_id'] ?? 0);
    $qte = max(1, min(MAX_QTE, (int)($_POST['quantite'] ?? 1)));

    $st = $db->prepare('SELECT v.id, v.taille, v.couleur, v.stock, a.id AS article_id, a.nom
                        FROM article_variantes v JOIN articles a ON a.id = v.article_id WHERE v.id = ?');
    $st->execute([$vid]);
    $v = $st->fetch();

    $retour = 'acceuilcfa.php';
    if (!$v) {
        flash('err', tr('variante_inv'));
    } else {
        $retour = 'produit.php?id=' . (int)$v['article_id'];
        $nom    = $v['nom'] . ' ' . libelle_variante($v['taille'], $v['couleur']);
        $stock  = (int)$v['stock'];
        $deja   = (int)($_SESSION['cart'][$vid]['quantite'] ?? 0);

        if ($stock < 1) {
            flash('err', tr('stock_insuffisant', trim($nom), 0));
        } else {
            $voulu = min(MAX_QTE, $deja + $qte);
            $final = min($voulu, $stock);
            $_SESSION['cart'][$vid] = ['quantite' => $final];
            if ($final < $deja + $qte && $final === $stock) { flash('err', tr('ajoute_cap', $stock)); }
            else                                            { flash('ok', tr('ajoute_ok')); }
        }
    }
    header('Location: ' . $retour);
    exit;
}
header('Location: acceuilcfa.php');
exit;
