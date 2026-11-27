<?php
require_once __DIR__ . '/config.php';

$nom   = $_SESSION['client_nom']   ?? '';
$email = $_SESSION['client_email'] ?? '';
$msg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nom   = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $msg   = trim($_POST['message'] ?? '');

    if (!empty($_POST['site'])) {                                  // champ piège (anti-robots) : on fait semblant que tout va bien
        flash('ok', tr('contact_ok')); header('Location: contact.php'); exit;
    }
    if (limite_atteinte('contact', 3, 900)) {
        flash('err', tr('err_trop_essais'));
    } elseif (mb_strlen($nom) < 2 || mb_strlen($nom) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($msg) < 10 || mb_strlen($msg) > 3000) {
        flash('err', tr('contact_invalide'));
    } else {
        limite_noter('contact');
        [$ok, $err] = envoyer_email(ADMIN_EMAIL, 'Contact site : ' . $nom, "De : $nom <$email>\n\n$msg\n", $email);
        if ($ok) { flash('ok', tr('contact_ok')); header('Location: contact.php'); exit; }
        error_log('CFASHOP contact : ' . $err);
        flash('err', tr('contact_err'));
    }
}

$page_title = 'page_contact';
$theme      = 'dark';
require __DIR__ . '/includes/header.php';
$T = BOUTIQUE_TEXTES[$langue_actuelle];
$wa = 'https://wa.me/' . WHATSAPP_NUM;
?>
<main class="max-w-4xl mx-auto px-4 py-8 text-gray-100">
    <h1 class="text-3xl font-black uppercase tracking-tight mb-2"><?= t('contact_titre') ?></h1>
    <p class="text-gray-400 mb-6"><?= t('contact_intro') ?></p>
    <?= flash_html() ?>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <form method="post" action="contact.php" class="bg-gray-950 border border-gray-800 p-6 rounded-xl space-y-4">
            <?= csrf_field() ?>
            <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Site <input type="text" name="site" tabindex="-1" autocomplete="off"></label></div>
            <div>
                <label for="nom" class="block text-xs uppercase font-bold text-gray-400 mb-1"><?= t('contact_nom') ?></label>
                <input id="nom" type="text" name="nom" required maxlength="100" value="<?= e($nom) ?>" class="w-full bg-gray-900 border border-gray-800 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-pink-500">
            </div>
            <div>
                <label for="email" class="block text-xs uppercase font-bold text-gray-400 mb-1"><?= t('contact_email') ?></label>
                <input id="email" type="email" name="email" required maxlength="150" value="<?= e($email) ?>" class="w-full bg-gray-900 border border-gray-800 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-pink-500">
            </div>
            <div>
                <label for="message" class="block text-xs uppercase font-bold text-gray-400 mb-1"><?= t('contact_message') ?></label>
                <textarea id="message" name="message" required rows="5" maxlength="3000" class="w-full bg-gray-900 border border-gray-800 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-pink-500"><?= e($msg) ?></textarea>
            </div>
            <button type="submit" class="w-full bg-pink-600 hover:bg-pink-700 text-white font-bold py-3 rounded-lg transition uppercase tracking-wider text-sm"><?= t('contact_envoyer') ?></button>
        </form>

        <div class="bg-gray-950 border border-gray-800 p-6 rounded-xl space-y-5 h-fit">
            <h2 class="text-sm uppercase font-bold tracking-wider text-gray-300"><?= t('contact_coordonnees') ?></h2>
            <a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-lg transition uppercase tracking-wider text-sm">
                <i class="fa-brands fa-whatsapp text-lg"></i> <?= t('contact_whatsapp') ?>
            </a>
            <ul class="text-sm text-gray-300 space-y-2">
                <li><i class="fa-solid fa-phone w-5 text-pink-500"></i> <?= e(BOUTIQUE_TEL) ?></li>
                <li><i class="fa-solid fa-envelope w-5 text-pink-500"></i> <?= e(BOUTIQUE_EMAIL) ?></li>
                <li><i class="fa-solid fa-location-dot w-5 text-pink-500"></i> <?= e(BOUTIQUE_ADRESSE) ?></li>
                <li><i class="fa-solid fa-clock w-5 text-pink-500"></i> <?= t('contact_horaires') ?> : <?= e($T['horaires']) ?></li>
            </ul>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php';
