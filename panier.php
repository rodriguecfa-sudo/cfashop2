<?php
require_once __DIR__ . '/config.php';
require_login();

[$lignes, $total] = panier_lignes($db);
$stock_ko = false;
foreach ($lignes as $l) { if (!$l['stock_ok']) { $stock_ko = true; } }

$page_title = 'page_panier';
$theme      = 'dark';
require __DIR__ . '/includes/header.php';
?>
<main class="max-w-6xl mx-auto px-4 py-8 text-gray-100">
    <div class="flex justify-between items-center mb-8 gap-4">
        <h1 class="text-3xl font-black uppercase tracking-tight flex items-center gap-3">
            <i class="fa-solid fa-basket-shopping text-pink-500"></i> <?= t('panier_titre') ?>
        </h1>
        <a href="acceuilcfa.php" class="text-xs font-bold uppercase tracking-widest text-gray-400 hover:text-white transition">
            <i class="fa-solid fa-arrow-left mr-1"></i> <?= t('continuer_achats') ?>
        </a>
    </div>
    <?= flash_html() ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-4">
            <?php if (!$lignes): ?>
                <div class="bg-gray-950 border border-gray-800 p-8 rounded-xl text-center">
                    <i class="fa-solid fa-bag-shopping text-5xl text-gray-700 mb-4"></i>
                    <p class="text-gray-400 text-lg font-medium"><?= t('panier_vide') ?></p>
                    <a href="acceuilcfa.php" class="mt-4 inline-block bg-white text-black font-bold text-xs uppercase tracking-widest px-6 py-3 transition hover:bg-pink-600 hover:text-white"><?= t('decouvrir_collections') ?></a>
                </div>
            <?php else: foreach ($lignes as $l): $opt = libelle_variante($l['taille'], $l['couleur']); ?>
                <div class="bg-gray-950 border <?= $l['stock_ok'] ? 'border-gray-800 hover:border-gray-700' : 'border-red-800' ?> p-4 rounded-xl flex items-center gap-4 transition">
                    <a href="produit.php?id=<?= (int)$l['id'] ?>"><img src="uploads/<?= e(rawurlencode($l['image'])) ?>" alt="" class="w-20 h-20 object-cover rounded-lg bg-gray-900"></a>

                    <div class="flex-1 min-w-0">
                        <h3 class="text-base font-bold text-white truncate"><?= e($l['nom']) ?></h3>
                        <?php if ($opt !== ''): ?><p class="text-xs text-gray-400 mt-0.5"><?= e($opt) ?></p><?php endif; ?>
                        <p class="text-sm text-pink-500 font-black mt-1"><?= fcfa($l['prix']) ?></p>
                        <?php if (!$l['stock_ok']): ?>
                            <p class="text-xs font-bold text-red-400 mt-1"><i class="fa-solid fa-triangle-exclamation mr-1"></i><?= t('panier_stock_alerte', max(0, (int)$l['stock'])) ?></p>
                        <?php endif; ?>
                        <div class="flex items-center gap-2 mt-2">
                            <span class="text-xs text-gray-400 uppercase tracking-wider mr-1"><?= t('quantite') ?> :</span>
                            <div class="flex items-center bg-gray-900 border border-gray-800 rounded-lg overflow-hidden h-8">
                                <form action="modifier_quantite.php" method="post" class="m-0 h-full">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$l['variante_id'] ?>">
                                    <input type="hidden" name="action" value="moins">
                                    <button type="submit" class="px-3 h-full text-gray-400 hover:bg-gray-800 hover:text-white transition font-bold" aria-label="-"><i class="fa-solid fa-minus text-xs"></i></button>
                                </form>
                                <span class="px-3 font-bold text-sm text-white border-x border-gray-800 bg-gray-950 flex items-center h-full"><?= (int)$l['quantite'] ?></span>
                                <form action="modifier_quantite.php" method="post" class="m-0 h-full">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$l['variante_id'] ?>">
                                    <input type="hidden" name="action" value="plus">
                                    <button type="submit" class="px-3 h-full text-gray-400 hover:bg-gray-800 hover:text-white transition font-bold" aria-label="+"><i class="fa-solid fa-plus text-xs"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="text-right hidden sm:block">
                        <p class="text-xs text-gray-500 uppercase tracking-wider"><?= t('total_produit') ?></p>
                        <p class="text-base font-black text-white mt-0.5"><?= fcfa($l['sous_total']) ?></p>
                    </div>

                    <form action="modifier_quantite.php" method="post" class="m-0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$l['variante_id'] ?>">
                        <input type="hidden" name="action" value="supprimer">
                        <button type="submit" title="<?= t('retirer') ?>" aria-label="<?= t('retirer') ?>"
                                class="w-9 h-9 flex items-center justify-center rounded-lg bg-red-950/40 border border-red-900/60 text-red-400 hover:bg-red-600 hover:text-white transition">
                            <i class="fa-solid fa-trash-can text-sm"></i>
                        </button>
                    </form>
                </div>
            <?php endforeach; endif; ?>
        </div>

        <?php if ($lignes): ?>
            <div class="bg-gray-950 border border-gray-800 p-6 rounded-xl shadow-xl h-fit lg:sticky lg:top-28">
                <h2 class="text-lg font-bold uppercase tracking-wider text-gray-300 pb-4 border-b border-gray-800 mb-4"><?= t('recapitulatif') ?></h2>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between text-gray-400"><span><?= t('sous_total') ?></span><span><?= fcfa($total) ?></span></div>
                    <div class="flex justify-between text-gray-400"><span><?= t('livraison') ?></span><span class="text-green-400 font-semibold"><?= t('livraison_info') ?></span></div>
                    <div class="border-t border-gray-800 pt-4 mt-2 flex justify-between items-end">
                        <span class="text-base font-bold text-white"><?= t('montant_total') ?></span>
                        <span class="text-2xl font-black text-pink-500"><?= fcfa($total) ?></span>
                    </div>
                </div>
                <?php if ($stock_ko): ?>
                    <p class="mt-5 text-xs text-red-400 font-semibold"><?= t('panier_corriger') ?></p>
                    <span class="w-full mt-3 bg-gray-800 text-gray-500 font-bold py-3 px-4 rounded-lg uppercase tracking-widest text-xs text-center block cursor-not-allowed"><?= t('passer_commande') ?></span>
                <?php else: ?>
                    <a href="caisse.php" class="w-full mt-6 bg-pink-600 hover:bg-pink-700 text-white font-bold py-3 px-4 rounded-lg transition uppercase tracking-widest text-xs text-center block shadow-lg shadow-pink-950/30">
                        <i class="fa-solid fa-bag-shopping mr-2"></i> <?= t('passer_commande') ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php';
