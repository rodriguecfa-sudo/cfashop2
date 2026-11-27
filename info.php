<?php
/** Pages d'information : livraison & retours, guide des tailles, CGV, politique de confidentialité (info.php?p=...). */
require_once __DIR__ . '/config.php';

$pages = ['livraison' => 'page_livraison', 'tailles' => 'page_tailles', 'cgv' => 'page_cgv', 'confidentialite' => 'page_confidentialite'];
$p = $_GET['p'] ?? '';
if (!isset($pages[$p])) { header('Location: acceuilcfa.php'); exit; }

$contenu = (require __DIR__ . '/lang/info_' . $langue_actuelle . '.php')[$p];
$T = BOUTIQUE_TEXTES[$langue_actuelle];
$remplace = [
    '{nom}' => BOUTIQUE_NOM, '{adresse}' => BOUTIQUE_ADRESSE, '{identite}' => BOUTIQUE_IDENTITE, '{tel}' => BOUTIQUE_TEL,
    '{email}' => BOUTIQUE_EMAIL, '{retour_jours}' => (string)RETOUR_JOURS, '{horaires}' => $T['horaires'], '{zones}' => $T['zones'],
    '{delai}' => $T['delai'], '{frais}' => $T['frais'], '{paiement}' => $T['paiement'], '{conservation}' => $T['conservation'],
];
$r = fn(string $s): string => e(strtr($s, $remplace));

$incomplet = !empty($_SESSION['admin_connecte']) && (strpos(BOUTIQUE_ADRESSE . BOUTIQUE_IDENTITE . $T['frais'], 'COMPLÉTER') !== false || strpos($T['frais'], 'COMPLETE') !== false);

$page_title = $pages[$p];
$theme      = 'dark';
require __DIR__ . '/includes/header.php';
?>
<main class="max-w-3xl mx-auto px-4 py-8">
    <?php if ($incomplet): ?>
        <div class="mb-4 p-3 rounded-lg bg-yellow-950 text-yellow-300 border border-yellow-800 text-sm"><i class="fa-solid fa-triangle-exclamation mr-1"></i> <?= t('a_completer') ?></div>
    <?php endif; ?>

    <article class="bg-white text-gray-800 rounded-2xl p-6 sm:p-10 shadow-xl">
        <h1 class="text-3xl font-black text-gray-900 mb-2"><?= $r($contenu['titre']) ?></h1>
        <?php if (in_array($p, ['cgv', 'confidentialite'], true)): ?>
            <p class="text-xs text-gray-500 mb-6"><?= t('maj', DATE_MAJ_LEGAL) ?></p>
        <?php endif; ?>
        <?php if (!empty($contenu['intro'])): ?><p class="mb-6 text-gray-600"><?= $r($contenu['intro']) ?></p><?php endif; ?>

        <?php foreach ($contenu['sections'] as $s): ?>
            <section class="mt-7">
                <h2 class="text-lg font-bold text-gray-900 mb-2"><?= $r($s['h']) ?></h2>
                <?php foreach ($s['p'] ?? [] as $para): ?><p class="mb-2 leading-relaxed"><?= $r($para) ?></p><?php endforeach; ?>
                <?php if (!empty($s['ul'])): ?>
                    <ul class="list-disc pl-6 space-y-1 mb-2">
                        <?php foreach ($s['ul'] as $li): ?><li class="leading-relaxed"><?= $r($li) ?></li><?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if (!empty($s['table'])): ?>
                    <div class="overflow-x-auto mt-2">
                        <table class="w-full text-sm text-left border border-gray-200">
                            <thead class="bg-gray-100"><tr><?php foreach ($s['table']['head'] as $h): ?><th class="px-3 py-2 font-bold border-b border-gray-200"><?= $r($h) ?></th><?php endforeach; ?></tr></thead>
                            <tbody>
                                <?php foreach ($s['table']['rows'] as $row): ?>
                                    <tr class="odd:bg-white even:bg-gray-50"><?php foreach ($row as $i => $cell): ?><td class="px-3 py-2 border-b border-gray-100 <?= $i === 0 ? 'font-bold' : '' ?>"><?= $r($cell) ?></td><?php endforeach; ?></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </article>
</main>
<?php require __DIR__ . '/includes/footer.php';
