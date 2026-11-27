<?php
/* Variables fournies par admin_header.php : $page_courante, $cnt (statuts), $cntCat (catégories), $categorie_selectionnee, $statut_filtre */
$actif   = 'text-white font-bold bg-gray-900 border border-gray-800';
$inactif = 'text-gray-400 hover:bg-gray-900/50 hover:text-white border border-transparent';
$cats = ['homme' => ['♂', 'man'], 'femme' => ['♀', 'woman'], 'enfants' => ['👶', 'children'], 'accessoires' => ['🎒', 'accessories']];
$statuts = [   // clé de filtre => [statut en base, icône, clé de langue, classes du compteur]
    'attente'   => ['En attente', 'fa-clock text-yellow-500',        'pending',   'bg-yellow-950 text-yellow-400 border-yellow-900'],
    'confirmee' => ['Confirmée',  'fa-thumbs-up text-blue-500',      'confirmed', 'bg-blue-950 text-blue-400 border-blue-900'],
    'livree'    => ['Livrée',     'fa-circle-check text-green-500',  'delivered', 'bg-green-950 text-green-400 border-green-900'],
    'annulee'   => ['Annulée',    'fa-circle-xmark text-red-500',    'cancelled', 'bg-red-950 text-red-400 border-red-900'],
];
?>
<aside class="w-64 bg-gray-950 border-r border-gray-800 flex flex-col justify-between shrink-0">
    <div class="p-6">
        <div class="flex items-center gap-3 mb-8">
            <span class="text-2xl font-black tracking-wider text-pink-500">CFA SHOP</span>
            <span class="bg-gray-800 text-[10px] uppercase font-bold px-2 py-0.5 rounded text-gray-400">Admin</span>
        </div>

        <nav class="space-y-1">
            <a href="admin_stats.php" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm mb-3 transition <?= $page_courante === 'admin_stats.php' ? 'text-white bg-pink-950/30 border border-pink-500/40 font-bold' : 'text-gray-400 border border-dashed border-gray-800 hover:border-pink-500/40 hover:text-white' ?>">
                <i class="fa-solid fa-chart-line text-lg w-6 text-center text-pink-500"></i> <?= tae('stats') ?>
            </a>

            <a href="admin_catalogue.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-sm transition <?= $page_courante === 'admin_catalogue.php' ? $actif : $inactif ?>">
                <i class="fa-solid fa-boxes-stacked text-lg w-6 text-center text-pink-500"></i> <?= tae('catalogue') ?>
            </a>

            <?php if ($page_courante === 'admin_catalogue.php'): ?>
                <div class="space-y-0.5 pl-6 pt-1">
                    <?php foreach ($cats as $cle => [$icone, $label]): ?>
                        <a href="admin_catalogue.php?cat=<?= e($cle) ?>" class="flex items-center justify-between px-3 py-1.5 rounded-lg text-xs font-medium transition <?= $categorie_selectionnee === $cle ? 'text-white bg-pink-950/30 font-bold border border-pink-900/50' : 'text-gray-400 hover:text-white hover:bg-gray-900 border border-transparent' ?>">
                            <span><?= $icone ?> <?= tae($label) ?></span>
                            <span class="bg-gray-900 text-gray-400 px-1.5 py-0.5 rounded text-[10px] border border-gray-800"><?= (int)$cntCat[$cle] ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="pt-4 pb-1 px-4 text-[10px] font-bold uppercase tracking-wider text-gray-500"><?= tae('orders_mgmt') ?></div>

            <a href="admin_commandes.php" class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm transition <?= $page_courante === 'admin_commandes.php' && $statut_filtre === '' ? $actif : $inactif ?>">
                <i class="fa-solid fa-receipt text-gray-500 w-5 text-center"></i> <?= tae('all_orders') ?>
            </a>

            <?php foreach ($statuts as $cle => [$statutBase, $icone, $label, $classes]): ?>
                <a href="admin_commandes.php?statut=<?= e($cle) ?>" class="flex items-center justify-between pl-6 pr-4 py-2.5 rounded-lg text-sm transition <?= $page_courante === 'admin_commandes.php' && $statut_filtre === $cle ? $actif : $inactif ?>">
                    <span class="flex items-center gap-2"><i class="fa-solid <?= $icone ?>"></i> <?= tae($label) ?></span>
                    <span class="border text-xs font-bold px-2 py-0.5 rounded-full <?= $classes ?>"><?= (int)$cnt[$statutBase] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="p-6 border-t border-gray-800 space-y-4">
        <a href="admin_email.php" class="flex items-center gap-3 text-sm transition <?= $page_courante === 'admin_email.php' ? 'text-white font-bold' : 'text-gray-400 hover:text-white' ?>">
            <i class="fa-solid fa-envelope"></i> <?= tae('email_test') ?>
        </a>
        <a href="admin_mdp.php" class="flex items-center gap-3 text-sm transition <?= $page_courante === 'admin_mdp.php' ? 'text-white font-bold' : 'text-gray-400 hover:text-white' ?>">
            <i class="fa-solid fa-key"></i> <?= tae('my_password') ?>
        </a>
        <a href="acceuilcfa.php" class="flex items-center gap-3 text-sm text-gray-400 hover:text-white transition">
            <i class="fa-solid fa-arrow-left"></i> <?= tae('view_site') ?>
        </a>
        <form action="logout_admin.php" method="post" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="flex items-center gap-3 text-sm text-red-400 hover:text-red-500 transition font-semibold">
                <i class="fa-solid fa-power-off"></i> <?= tae('logout') ?>
            </button>
        </form>
    </div>
</aside>
