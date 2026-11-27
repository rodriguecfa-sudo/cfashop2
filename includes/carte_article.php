<?php /* Variable attendue : $article (id, nom, prix, image, stock_total) */
$epuise = (int)($article['stock_total'] ?? 0) <= 0; ?>
<a href="produit.php?id=<?= (int)$article['id'] ?>" class="category-card group block !h-[300px]">
    <img src="uploads/<?= e(rawurlencode($article['image'])) ?>" alt="<?= e($article['nom']) ?>" loading="lazy" class="<?= $epuise ? 'grayscale' : '' ?>">
    <div class="shade"></div>
    <?php if ($epuise): ?>
        <span class="absolute top-3 left-3 z-10 bg-red-600 text-white text-[10px] font-bold uppercase tracking-widest px-2 py-1 rounded"><?= t('epuise') ?></span>
    <?php endif; ?>
    <div class="card-overlay !bottom-5 !left-5">
        <h2 class="card-title !text-lg mb-1"><?= e($article['nom']) ?></h2>
        <p class="text-white font-black mb-2"><?= fcfa($article['prix']) ?></p>
        <span class="inline-block bg-white text-black px-4 py-1 font-bold text-[10px] uppercase rounded group-hover:bg-pink-600 group-hover:text-white transition"><?= t('voir_produit') ?></span>
    </div>
</a>
