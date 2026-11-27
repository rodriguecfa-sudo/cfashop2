<?php
/**
 * Page catalogue unique pour les 4 catégories.
 * homme.php, femme.php, enfant.php et accessoires.php définissent $cat puis incluent ce fichier.
 */
require_once __DIR__ . '/config.php';
require_login();

$categories = [
    'homme' => [
        ['photo-1490578474895-699cd4e2cf59.jpg', 'new1'],
        ['4f9d5155305b8605ada76cb3ed6ea7dc.jpg', 'new2'],
        ['R.jpg', 'homme'],
        ['7f5de7a031d0ca2084d5a652849f287b.jpg', 'coton'],
        ['0eef1950382298f6a638d1ed3efac140.jpg', 'qualite'],
    ],
    'femme' => [
        ['525f3ae38babf2535e84c60c1a5e970d.jpg', 'new1'],
        ['7c05063b873eb767924f072f9ce84bae.jpg', 'new2'],
        ['photo-1483985988355-763728e1935b.jpg', 'femme'],
        ['45468e81462604b724bab8b2ad2dbc28.jpg', 'qualite'],
    ],
    'enfants' => [
        ['db330779d812f79d32d950e9e98a7383.jpg', 'new1'],
        ['R (1).jpg', 'new2'],
        ['80885d078fa6f76a02bf58ee260aaed8.jpg', 'boygirl'],
        ['27ae8a18959809a7f86a51839a934054.jpg', 'leger'],
        ['9ceca8b4bed75c11116a3bd0964a8b78.jpg', 'enfant'],
    ],
    'accessoires' => [
        // Ajoutez ici d'autres photos d'accessoires : [fichier, 'access']
        ['Accessoires-hommes-printemps-été-2018-trucsdemec.fr-blog-lifestyle-masculin-blog-mode-homme-beauté-homme-6.jpg', 'access'],
    ],
];

$cat = $cat ?? ($_GET['cat'] ?? '');
if (!isset($categories[$cat])) { http_response_code(404); exit('404'); }
$slides = $categories[$cat];

$parPage = 12;
$st = $db->prepare('SELECT COUNT(*) FROM articles WHERE categorie = ?');
$st->execute([$cat]);
$nb_articles = (int)$st->fetchColumn();
$nb_pages    = max(1, (int)ceil($nb_articles / $parPage));
$page        = min(max(1, (int)($_GET['p'] ?? 1)), $nb_pages);

$st = $db->prepare('SELECT a.id, a.nom, a.prix, a.image, COALESCE((SELECT SUM(v.stock) FROM article_variantes v WHERE v.article_id = a.id), 0) AS stock_total FROM articles a WHERE a.categorie = :c ORDER BY a.id DESC LIMIT :l OFFSET :o');
$st->bindValue(':c', $cat);
$st->bindValue(':l', $parPage, PDO::PARAM_INT);
$st->bindValue(':o', ($page - 1) * $parPage, PDO::PARAM_INT);
$st->execute();
$articles = $st->fetchAll();

$page_title = 'page_' . $cat;
$theme      = 'dark';
$script     = basename($_SERVER['SCRIPT_NAME']);

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/carousel.php';
?>
<main class="container-fluid px-4 py-8">
    <?= flash_html() ?>
    <?php if (!$articles): ?>
        <p class="text-white italic text-center"><?= t('aucun_article') ?></p>
    <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($articles as $article) { require __DIR__ . '/includes/carte_article.php'; } ?>
        </div>

        <?php if ($nb_pages > 1): ?>
            <nav class="flex justify-center items-center gap-2 mt-10 text-sm font-bold" aria-label="Pagination">
                <?php if ($page > 1): ?>
                    <a class="px-4 py-2 rounded bg-white text-black hover:bg-pink-600 hover:text-white transition" href="<?= e($script . '?' . http_build_query(array_merge($_GET, ['p' => $page - 1]))) ?>"><?= t('precedent') ?></a>
                <?php endif; ?>
                <span class="text-white px-3"><?= $page ?> / <?= $nb_pages ?></span>
                <?php if ($page < $nb_pages): ?>
                    <a class="px-4 py-2 rounded bg-white text-black hover:bg-pink-600 hover:text-white transition" href="<?= e($script . '?' . http_build_query(array_merge($_GET, ['p' => $page + 1]))) ?>"><?= t('suivant') ?></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php';
