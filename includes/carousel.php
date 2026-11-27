<?php /* Variable attendue : $slides = [[fichier_image, clé_de_langue], ...]  (textes : s_<clé>_t et s_<clé>_x) */ ?>
<div id="headerCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="3000">
    <div class="carousel-inner">
        <?php foreach ($slides as $i => [$img, $k]): ?>
            <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                <img src="<?= e(rawurlencode($img)) ?>" alt="<?= t('s_' . $k . '_t') ?>">
                <div class="carousel-caption">
                    <h2 class="text-5xl md:text-7xl font-black text-white mb-6 uppercase"><?= t('s_' . $k . '_t') ?></h2>
                    <p class="bg-white text-black px-8 py-3 font-bold uppercase tracking-widest"><?= t('s_' . $k . '_x') ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if (count($slides) > 1): ?>
        <button class="carousel-control-prev" type="button" data-bs-target="#headerCarousel" data-bs-slide="prev" aria-label="Précédent"><span class="carousel-control-prev-icon"></span></button>
        <button class="carousel-control-next" type="button" data-bs-target="#headerCarousel" data-bs-slide="next" aria-label="Suivant"><span class="carousel-control-next-icon"></span></button>
    <?php endif; ?>
</div>
