<?php
require_once __DIR__ . '/config.php';
require_login();

$st = $db->prepare('SELECT id, nom, categorie, prix, image, description FROM articles WHERE id = ?');
$st->execute([(int)($_GET['id'] ?? 0)]);
$article = $st->fetch();
if (!$article) { http_response_code(404); flash('err', tr('art_introuvable')); header('Location: acceuilcfa.php'); exit; }

$st = $db->prepare('SELECT id, taille, couleur, stock FROM article_variantes WHERE article_id = ? ORDER BY id');
$st->execute([$article['id']]);
$variantes = $st->fetchAll();

$tailles  = array_values(array_unique(array_filter(array_column($variantes, 'taille'),  fn($x) => $x !== '')));
$couleurs = array_values(array_unique(array_filter(array_column($variantes, 'couleur'), fn($x) => $x !== '')));
$stock_total = array_sum(array_column($variantes, 'stock'));
$pages_cat = ['homme' => 'homme.php', 'femme' => 'femme.php', 'enfants' => 'enfant.php', 'accessoires' => 'accessoires.php'];
$lien_cat  = $pages_cat[$article['categorie']] ?? 'acceuilcfa.php';

$js = fn($v) => json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

$page_title = 'page_produit';
$theme      = 'dark';
require __DIR__ . '/includes/header.php';
?>
<main class="max-w-6xl mx-auto px-4 py-8 text-gray-100">
    <a href="<?= e($lien_cat) ?>" class="text-xs font-bold uppercase tracking-widest text-gray-400 hover:text-white transition"><i class="fa-solid fa-arrow-left mr-1"></i> <?= t('retour_cat') ?></a>
    <?= flash_html() ?>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-10 mt-6">
        <div class="rounded-2xl overflow-hidden bg-gray-950 border border-gray-800">
            <img src="uploads/<?= e(rawurlencode($article['image'])) ?>" alt="<?= e($article['nom']) ?>" class="w-full h-full max-h-[640px] object-cover <?= $stock_total <= 0 ? 'grayscale' : '' ?>">
        </div>

        <div>
            <h1 class="text-3xl font-black uppercase tracking-tight"><?= e($article['nom']) ?></h1>
            <p class="text-2xl font-black text-pink-500 mt-2"><?= fcfa($article['prix']) ?></p>

            <?php if (trim((string)$article['description']) !== ''): ?>
                <div class="mt-5">
                    <h2 class="text-xs uppercase font-bold tracking-wider text-gray-400 mb-1"><?= t('description') ?></h2>
                    <p class="text-sm text-gray-300 leading-relaxed"><?= nl2br(e($article['description'])) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($stock_total <= 0): ?>
                <p class="mt-8 inline-block bg-red-950 text-red-400 border border-red-800 px-4 py-2 rounded-lg text-sm font-bold uppercase tracking-wider"><?= t('epuise') ?></p>
            <?php else: ?>
                <form method="post" action="ajouter_panier.php" class="mt-6 space-y-5" id="form-produit">
                    <?= csrf_field() ?>
                    <input type="hidden" name="variante_id" id="variante_id" value="">

                    <?php if ($tailles): ?>
                        <div>
                            <p class="text-xs uppercase font-bold tracking-wider text-gray-400 mb-2"><?= t('opt_taille') ?> <a href="info.php?p=tailles" target="_blank" class="ml-2 normal-case font-normal underline text-pink-400"><?= t('guide_tailles') ?></a></p>
                            <div class="flex flex-wrap gap-2" id="liste-tailles">
                                <?php foreach ($tailles as $tl): ?>
                                    <button type="button" data-valeur="<?= e($tl) ?>" class="opt-t px-4 py-2 border rounded-lg text-sm font-bold"><?= e($tl) ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($couleurs): ?>
                        <div>
                            <p class="text-xs uppercase font-bold tracking-wider text-gray-400 mb-2"><?= t('opt_couleur') ?></p>
                            <div class="flex flex-wrap gap-2" id="liste-couleurs">
                                <?php foreach ($couleurs as $cl): ?>
                                    <button type="button" data-valeur="<?= e($cl) ?>" class="opt-c px-4 py-2 border rounded-lg text-sm font-bold"><?= e($cl) ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div>
                        <label for="quantite" class="block text-xs uppercase font-bold tracking-wider text-gray-400 mb-2"><?= t('opt_qte') ?></label>
                        <input id="quantite" type="number" name="quantite" value="1" min="1" max="<?= MAX_QTE ?>" class="w-24 bg-gray-900 border border-gray-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-pink-500">
                    </div>

                    <p id="msg-stock" class="text-sm font-semibold min-h-[1.25rem]" aria-live="polite"></p>

                    <button type="submit" id="btn-ajouter" disabled class="w-full bg-pink-600 hover:bg-pink-700 disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold py-3 px-4 rounded-lg transition uppercase tracking-widest text-sm">
                        <i class="fa-solid fa-bag-shopping mr-2"></i> <?= t('ajouter_panier') ?>
                    </button>
                </form>

                <script>
                (function () {
                    const V = <?= $js(array_map(fn($v) => ['id' => (int)$v['id'], 't' => $v['taille'], 'c' => $v['couleur'], 's' => (int)$v['stock']], $variantes)) ?>;
                    const MAX = <?= (int)MAX_QTE ?>;
                    const TXT = { ok: <?= $js(tr('stock_ok')) ?>, restant: <?= $js(tr('stock_restant', 0)) ?>, nul: <?= $js(tr('stock_nul')) ?>, choisir: <?= $js(tr('choisir_options')) ?> };
                    const aTailles = V.some(v => v.t !== ''), aCouleurs = V.some(v => v.c !== '');
                    let selT = aTailles ? null : '', selC = aCouleurs ? null : '';
                    const uniques = k => [...new Set(V.map(v => v[k]).filter(x => x !== ''))];
                    if (uniques('t').length === 1) selT = uniques('t')[0];
                    if (uniques('c').length === 1) selC = uniques('c')[0];

                    const champ = document.getElementById('variante_id'), btn = document.getElementById('btn-ajouter');
                    const msg = document.getElementById('msg-stock'), qte = document.getElementById('quantite');
                    const dispoT = t => V.some(v => v.t === t && v.s > 0 && (selC === null || v.c === selC));
                    const dispoC = c => V.some(v => v.c === c && v.s > 0 && (selT === null || v.t === selT));

                    function style(b, actif, dispo) {
                        b.disabled = !dispo;
                        b.className = b.className.replace(/\b(bg-white|text-black|border-white|border-gray-600|text-gray-200|opacity-40|line-through|cursor-not-allowed)\b/g, '').trim() + ' ' +
                            (actif ? 'bg-white text-black border-white' : 'border-gray-600 text-gray-200') + (dispo ? '' : ' opacity-40 line-through cursor-not-allowed');
                    }
                    function maj() {
                        document.querySelectorAll('.opt-t').forEach(b => style(b, b.dataset.valeur === selT, dispoT(b.dataset.valeur)));
                        document.querySelectorAll('.opt-c').forEach(b => style(b, b.dataset.valeur === selC, dispoC(b.dataset.valeur)));
                        const v = (selT !== null && selC !== null) ? V.find(x => x.t === selT && x.c === selC) : null;
                        champ.value = v ? v.id : '';
                        qte.max = v ? Math.max(1, Math.min(MAX, v.s)) : MAX;
                        if (v && +qte.value > +qte.max) qte.value = qte.max;
                        btn.disabled = !(v && v.s > 0);
                        if (!v && (selT === null || selC === null)) { msg.textContent = TXT.choisir; msg.className = 'text-sm font-semibold text-gray-400'; }
                        else if (!v || v.s <= 0) { msg.textContent = TXT.nul; msg.className = 'text-sm font-semibold text-red-400'; }
                        else if (v.s <= 5) { msg.textContent = TXT.restant.replace('0', v.s); msg.className = 'text-sm font-semibold text-yellow-400'; }
                        else { msg.textContent = TXT.ok; msg.className = 'text-sm font-semibold text-green-400'; }
                    }
                    document.querySelectorAll('.opt-t').forEach(b => b.addEventListener('click', () => { selT = b.dataset.valeur; maj(); }));
                    document.querySelectorAll('.opt-c').forEach(b => b.addEventListener('click', () => { selC = b.dataset.valeur; maj(); }));
                    maj();
                })();
                </script>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php';
