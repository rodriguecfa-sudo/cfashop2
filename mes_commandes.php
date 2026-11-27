<?php
require_once __DIR__ . '/config.php';
require_login();

$st = $db->prepare('SELECT * FROM commandes WHERE client_id = ? ORDER BY id DESC');
$st->execute([$_SESSION['client_id']]);
$commandes = $st->fetchAll();

// statut en base => [clé de langue, classes du badge]
$statuts = [
    'En attente' => ['st_attente',  'bg-yellow-950/50 border-yellow-800 text-yellow-400'],
    'Confirmée'  => ['st_confirmee','bg-blue-950/50 border-blue-800 text-blue-400'],
    'Livrée'     => ['st_livree',   'bg-green-950/50 border-green-800 text-green-400'],
    'Annulée'    => ['st_annulee',  'bg-gray-900 border-gray-800 text-gray-500 line-through'],
];

$page_title = 'page_commandes';
$theme      = 'dark';
require __DIR__ . '/includes/header.php';
?>
<main class="max-w-4xl mx-auto px-4 py-8 text-gray-100">
    <div class="flex justify-between items-center mb-8">
        <h1 class="text-2xl font-black uppercase tracking-tight"><?= t('commandes_titre') ?></h1>
        <a href="acceuilcfa.php" class="text-xs font-bold uppercase text-gray-400 hover:text-white"><i class="fa-solid fa-arrow-left mr-1"></i> <?= t('boutique') ?></a>
    </div>
    <?= flash_html() ?>

    <div class="space-y-4">
        <?php if (!$commandes): ?>
            <p class="text-gray-400 italic text-center"><?= t('aucune_commande') ?></p>
        <?php else: foreach ($commandes as $c): ?>
            <?php [$cle, $classes] = $statuts[$c['statut']] ?? $statuts['En attente']; ?>
            <div class="bg-gray-950 border border-gray-800 p-5 rounded-xl flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <span class="text-xs text-gray-500"><?= t('commande_num') ?> #<?= (int)$c['id'] ?> — <?= e(date('d/m/Y H:i', strtotime($c['date_commande']))) ?></span>
                    <h3 class="text-sm font-bold text-gray-300 mt-1"><?= t('articles') ?> : <span class="font-normal text-gray-400"><?= e($c['articles']) ?></span></h3>
                    <p class="text-pink-500 font-black mt-1"><?= fcfa($c['total']) ?></p>
                </div>
                <div class="flex items-center gap-4 w-full md:w-auto justify-between md:justify-end">
                    <span class="border px-3 py-1 rounded-full text-xs font-bold <?= $classes ?>"><?= t($cle) ?></span>
                    <?php if ($c['statut'] === 'En attente'): ?>
                        <form action="annuler_commande.php" method="post" class="m-0" onsubmit="return confirm(<?= e(json_encode(tr('confirm_annuler'), JSON_UNESCAPED_UNICODE)) ?>);">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <button type="submit" class="bg-red-950/60 border border-red-800 text-red-400 px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-red-600 hover:text-white transition">
                                <i class="fa-solid fa-xmark mr-1"></i> <?= t('annuler') ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php';
