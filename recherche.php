<?php
require_once __DIR__ . '/config.php';
require_login();

$q = mb_substr(trim($_GET['q'] ?? ''), 0, 80);
$articles = [];
if ($q !== '') {
    $st = $db->prepare('SELECT a.id, a.nom, a.prix, a.image, COALESCE((SELECT SUM(v.stock) FROM article_variantes v WHERE v.article_id = a.id), 0) AS stock_total FROM articles a WHERE a.nom LIKE ? ORDER BY a.id DESC LIMIT 48');
    $st->execute(['%' . addcslashes($q, '%_\\') . '%']);
    $articles = $st->fetchAll();
}

$page_title = 'page_recherche';
$theme      = 'dark';
require __DIR__ . '/includes/header.php';
?>
<main class="container-fluid px-4 py-8">
    <?= flash_html() ?>
    <h1 class="text-2xl font-black text-white mb-6"><?= $q === '' ? t('page_recherche') : t('resultats_pour', $q) ?></h1>
    <?php if ($q !== '' && !$articles): ?>
        <p class="text-white italic"><?= t('aucun_resultat', $q) ?></p>
    <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($articles as $article) { require __DIR__ . '/includes/carte_article.php'; } ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php';
