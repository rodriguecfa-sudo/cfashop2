<?php
require_once __DIR__ . '/admin_config.php';
admin_require();

$stats = stats_par_jour($db, 30);

$ca_livre   = array_sum($stats['livrees']['ca']);
$nb_cours   = array_sum($stats['cours']['n']);
$nb_annulee = array_sum($stats['annulees']['n']);

$titre_page = 'titre_stats';
$sous_titre = ['sales_stats', 'sales_sub'];
require __DIR__ . '/admin_header.php';
?>
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-gray-950 border border-gray-800 rounded-xl p-5">
            <p class="text-xs uppercase font-bold tracking-wider text-gray-400"><?= tae('kpi_ca') ?></p>
            <p class="text-2xl font-black text-emerald-400 mt-2"><?= fcfa($ca_livre) ?></p>
        </div>
        <div class="bg-gray-950 border border-gray-800 rounded-xl p-5">
            <p class="text-xs uppercase font-bold tracking-wider text-gray-400"><?= tae('kpi_cours') ?></p>
            <p class="text-2xl font-black text-yellow-400 mt-2"><?= (int)$nb_cours ?></p>
        </div>
        <div class="bg-gray-950 border border-gray-800 rounded-xl p-5">
            <p class="text-xs uppercase font-bold tracking-wider text-gray-400"><?= tae('kpi_annulees') ?></p>
            <p class="text-2xl font-black text-red-400 mt-2"><?= (int)$nb_annulee ?></p>
        </div>
    </section>

    <?php require __DIR__ . '/admin_graphes.php'; ?>
<?php require __DIR__ . '/admin_footer.php';
