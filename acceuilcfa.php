<?php
require_once __DIR__ . '/config.php';

$page_title = 'page_accueil';
$theme      = 'light';

$slides = [
    ['741c6c0e2cc6eb255a7d27eb782efc4d.jpg', 'new1'],
    ['4f9d5155305b8605ada76cb3ed6ea7dc.jpg', 'new2'],
    ['R.jpg', 'homme'],
    ['525f3ae38babf2535e84c60c1a5e970d.jpg', 'femme'],
    ['R (1).jpg', 'enfant'],
];
$cartes = [
    ['homme.php',       'photo-1490578474895-699cd4e2cf59.jpg', 'cat_homme'],
    ['femme.php',       'photo-1483985988355-763728e1935b.jpg', 'cat_femme'],
    ['enfant.php',      'R (1).jpg',                            'cat_enfants'],
    ['accessoires.php', 'Accessoires-hommes-printemps-été-2018-trucsdemec.fr-blog-lifestyle-masculin-blog-mode-homme-beauté-homme-6.jpg', 'cat_accessoires'],
];

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/carousel.php';
?>
<main class="container-fluid px-4 py-8">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <?php foreach ($cartes as [$lien, $img, $cle]): ?>
            <a href="<?= e(filtrerLien($lien)) ?>" class="category-card group block">
                <img src="<?= e(rawurlencode($img)) ?>" alt="<?= t($cle) ?>" loading="lazy">
                <div class="shade"></div>
                <div class="card-overlay">
                    <h2 class="card-title mb-2"><?= t($cle) ?></h2>
                    <span class="bg-white text-black px-4 py-2 font-bold text-xs uppercase rounded group-hover:bg-pink-600 group-hover:text-white transition"><?= t('btn_decouvrir') ?></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php';
