<?php
require_once __DIR__ . '/config.php';
require_login();

$confirmation = null;
if (!empty($_SESSION['commande_ok'])) {          // page affichée après une commande réussie
    $confirmation = $_SESSION['commande_ok'];
    unset($_SESSION['commande_ok']);
}

$erreurs = [];
$lignes  = []; $total = 0;

if (!$confirmation) {
    [$lignes, $total] = panier_lignes($db);
    if (!$lignes) { header('Location: panier.php'); exit; }
    foreach ($lignes as $l) { if (!$l['stock_ok']) { header('Location: panier.php'); exit; } }   // stock modifié entre-temps

    // Préremplissage avec le profil du client
    $st = $db->prepare('SELECT nom_complet, telephone, ville FROM clients WHERE id = ?');
    $st->execute([$_SESSION['client_id']]);
    $profil = $st->fetch() ?: [];
    $nom   = $profil['nom_complet'] ?? '';
    $tel   = $profil['telephone'] ?? '';
    $ville = mb_strtoupper($profil['ville'] ?? '');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $nom   = trim($_POST['nom'] ?? '');
        $tel   = normaliser_telephone($_POST['telephone'] ?? '');
        $ville = mb_strtoupper(trim($_POST['ville'] ?? ''));

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 150)      { $erreurs[] = tr('err_nom'); }
        if (!telephone_valide($tel))                           { $erreurs[] = tr('err_tel'); }
        if (!in_array($ville, VILLES_CAMEROUN, true))          { $erreurs[] = tr('err_ville'); }
        if (empty($_POST['cgv']))                              { $erreurs[] = tr('err_cgv'); }

        if (!$erreurs) {
            $resume = implode(', ', array_map(function ($l) {
                $opt = libelle_variante($l['taille'], $l['couleur']);
                return $l['nom'] . ($opt !== '' ? ' ' . $opt : '') . ' (x' . $l['quantite'] . ')';
            }, $lignes));

            try {
                $db->beginTransaction();
                $db->prepare('INSERT INTO commandes (client_id, nom_client, telephone, ville, articles, total) VALUES (?,?,?,?,?,?)')
                   ->execute([$_SESSION['client_id'], $nom, $tel, $ville, $resume, $total]);
                $id_commande = (int)$db->lastInsertId();

                $li  = $db->prepare('INSERT INTO commande_articles (commande_id, article_id, variante_id, nom, taille, couleur, prix_unitaire, quantite) VALUES (?,?,?,?,?,?,?,?)');
                // Décrément ATOMIQUE du stock : refusé si le stock est devenu insuffisant (deux clients en même temps)
                $maj = $db->prepare('UPDATE article_variantes SET stock = stock - ? WHERE id = ? AND stock >= ?');
                foreach ($lignes as $l) {
                    $maj->execute([$l['quantite'], $l['variante_id'], $l['quantite']]);
                    if ($maj->rowCount() !== 1) { throw new RuntimeException('STOCK:' . $l['nom']); }
                    $li->execute([$id_commande, $l['id'], $l['variante_id'], $l['nom'], $l['taille'], $l['couleur'], $l['prix'], $l['quantite']]);
                }
                $db->commit();

                unset($_SESSION['cart']);
                $_SESSION['commande_ok'] = ['id' => $id_commande, 'total' => $total, 'nom' => $nom];
                header('Location: caisse.php');                // évite le double envoi au rafraîchissement
                session_write_close();                         // la session est enregistrée AVANT l'envoi des e-mails
                if (function_exists('fastcgi_finish_request')) { fastcgi_finish_request(); }
                notifier_commande($db, $id_commande);          // e-mail à la boutique + au client (n'empêche jamais la commande)
                exit;
            } catch (Throwable $e) {
                if ($db->inTransaction()) { $db->rollBack(); }
                if ($e instanceof RuntimeException && strpos($e->getMessage(), 'STOCK:') === 0) {
                    $erreurs[] = tr('err_stock', substr($e->getMessage(), 6));
                } else {
                    error_log('CFASHOP caisse : ' . $e->getMessage());
                    $erreurs[] = tr('err_generique');
                }
            }
        }
    }
}

$page_title = 'page_caisse';
$theme      = 'dark';
require __DIR__ . '/includes/header.php';
?>
<main class="max-w-md w-full mx-auto px-4 py-8 text-gray-100">
    <div class="bg-gray-950 border border-gray-800 p-6 rounded-xl shadow-xl">
        <h1 class="text-2xl font-bold text-center mb-6 text-pink-500"><?= t('caisse_titre') ?></h1>

        <?php if ($confirmation): ?>
            <?php $wa = 'https://wa.me/' . WHATSAPP_NUM . '?text=' . rawurlencode(tr('wa_msg', $confirmation['id'], fcfa($confirmation['total']), $confirmation['nom'])); ?>
            <div class="p-4 mb-4 rounded-lg bg-green-950 text-green-400 border border-green-800 text-center font-semibold">
                <?= t('commande_ok', $confirmation['nom'], $confirmation['id'], fcfa($confirmation['total'])) ?>
                <span class="block mt-2 text-sm font-normal text-green-300"><?= t('commande_ok_info') ?></span>
            </div>
            <a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="block w-full text-center bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-lg transition uppercase tracking-wider text-sm">
                <i class="fa-brands fa-whatsapp mr-2"></i><?= t('btn_whatsapp') ?>
            </a>
            <div class="flex justify-between mt-4 text-sm">
                <a href="acceuilcfa.php" class="underline text-white"><?= t('retour_boutique') ?></a>
                <a href="mes_commandes.php" class="underline text-white"><?= t('suivre_commandes') ?></a>
            </div>
        <?php else: ?>
            <div class="mb-5 text-sm space-y-1">
                <p class="text-xs uppercase font-bold text-gray-400 mb-2"><?= t('votre_commande') ?></p>
                <?php foreach ($lignes as $l): $opt = libelle_variante($l['taille'], $l['couleur']); ?>
                    <div class="flex justify-between gap-3 text-gray-300"><span><?= e($l['nom']) ?><?= $opt !== '' ? ' <span class="text-gray-500">(' . e($opt) . ')</span>' : '' ?> × <?= (int)$l['quantite'] ?></span><span class="whitespace-nowrap"><?= fcfa($l['sous_total']) ?></span></div>
                <?php endforeach; ?>
                <div class="flex justify-between font-black text-pink-500 border-t border-gray-800 pt-2 mt-2"><span><?= t('montant_total') ?></span><span><?= fcfa($total) ?></span></div>
            </div>

            <?php if ($erreurs): ?>
                <div class="p-3 mb-4 rounded-lg bg-red-950 text-red-400 border border-red-800 text-sm">
                    <?php foreach ($erreurs as $m): ?><p><?= e($m) ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="caisse.php" method="post" class="space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label for="nom" class="block text-xs uppercase font-bold text-gray-400 mb-1"><?= t('nom_complet') ?></label>
                    <input id="nom" type="text" name="nom" required maxlength="150" value="<?= e($nom) ?>" placeholder="<?= t('ph_nom') ?>"
                           class="w-full bg-gray-900 border border-gray-800 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-pink-500">
                </div>
                <div>
                    <label for="telephone" class="block text-xs uppercase font-bold text-gray-400 mb-1"><?= t('telephone_wa') ?></label>
                    <input id="telephone" type="tel" name="telephone" required value="<?= e($tel) ?>" placeholder="<?= t('ph_tel') ?>"
                           class="w-full bg-gray-900 border border-gray-800 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-pink-500">
                </div>
                <div>
                    <label for="ville" class="block text-xs uppercase font-bold text-gray-400 mb-1"><?= t('ville_livraison') ?></label>
                    <select id="ville" name="ville" required class="w-full bg-gray-900 border border-gray-800 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-pink-500">
                        <option value="" disabled <?= in_array($ville, VILLES_CAMEROUN, true) ? '' : 'selected' ?>><?= t('choisir_ville') ?></option>
                        <?php foreach (VILLES_CAMEROUN as $v): ?>
                            <option value="<?= e($v) ?>" <?= $v === $ville ? 'selected' : '' ?>><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <p class="text-xs text-gray-500"><?= t('paiement_info') ?></p>
                <label class="flex items-start gap-2 text-xs text-gray-400">
                    <input type="checkbox" name="cgv" required class="mt-0.5">
                    <span><?= t('consent_avant') ?><a href="info.php?p=cgv" target="_blank" rel="noopener" class="underline text-pink-400"><?= t('cgv') ?></a><?= t('consent_et') ?><a href="info.php?p=confidentialite" target="_blank" rel="noopener" class="underline text-pink-400"><?= t('privacy') ?></a>.</span>
                </label>
                <button type="submit" class="w-full bg-pink-600 hover:bg-pink-700 text-white font-bold py-3 rounded-lg transition uppercase tracking-wider text-sm mt-2"><?= t('confirmer_commande') ?></button>
            </form>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php';
