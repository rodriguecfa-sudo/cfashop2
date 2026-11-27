<?php
require_once __DIR__ . '/admin_config.php';
admin_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tester'])) {
    csrf_check();
    [$ok, $err] = envoyer_email(ADMIN_EMAIL, 'CFA SHOP : e-mail de test', ta('email_body') . "\n" . date('d/m/Y H:i:s') . "\n");
    flash($ok ? 'ok' : 'err', $ok ? ta('email_ok', ADMIN_EMAIL) : ta('email_fail', $err));
    header('Location: admin_email.php');
    exit;
}

$titre_page = 'titre_stats';
$sous_titre = ['email_title', 'email_sub'];
require __DIR__ . '/admin_header.php';
?>
    <section class="bg-gray-950 p-6 rounded-xl border border-gray-800 shadow-xl max-w-xl space-y-4">
        <p class="text-sm text-gray-300"><?= SMTP_HOST !== '' ? tae('email_mode_smtp', SMTP_HOST, SMTP_PORT) : tae('email_mode_mail') ?></p>
        <p class="text-sm text-gray-300"><?= tae('email_to', ADMIN_EMAIL) ?></p>
        <form method="post" action="admin_email.php">
            <?= csrf_field() ?>
            <button type="submit" name="tester" class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-3 px-5 rounded-lg transition uppercase tracking-wider text-sm">
                <i class="fa-solid fa-paper-plane mr-2"></i> <?= tae('email_send') ?>
            </button>
        </form>
    </section>
<?php require __DIR__ . '/admin_footer.php';
