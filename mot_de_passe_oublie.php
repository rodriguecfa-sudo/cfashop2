<?php
require_once __DIR__ . '/config.php';

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (limite_atteinte('oubli', 3, 900)) {
        $erreur = tr('err_trop_essais');
    } else {
        limite_noter('oubli');
        $email  = trim($_POST['email'] ?? '');
        $client = false;

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $st = $db->prepare('SELECT id, email FROM clients WHERE email = ?');
            $st->execute([$email]);
            $client = $st->fetch();
        }
        if ($client) {
            $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            // Le code n'est jamais stocké en clair ; l'expiration est calculée par PHP (même fuseau que la vérification)
            $db->prepare('UPDATE clients SET reset_token = ?, reset_expires_at = ?, reset_tentatives = 0 WHERE id = ?')
               ->execute([hash('sha256', $code), date('Y-m-d H:i:s', time() + 900), $client['id']]);

            [$envoye, $err_mail] = envoyer_email($client['email'], tr('mail_sujet'), tr('mail_corps', $code));
            if (!$envoye) { error_log('CFASHOP mot de passe oublié : ' . $err_mail); }

            if (APP_DEBUG) { flash('ok', 'DEBUG - code : ' . $code); }
        }
        // Même réponse que le compte existe ou non (empêche de deviner quels emails sont inscrits)
        $_SESSION['validation_client_id'] = $client ? (int)$client['id'] : 0;
        $_SESSION['code_envoye'] = true;
        header('Location: verifier_code.php');
        exit;
    }
}

$page_title = 'page_oubli';
$sous_titre = 'page_oubli';
$col        = 'col-lg-4';
require __DIR__ . '/includes/auth_head.php';
?>
                <p class="small text-muted text-center mt-3"><?= t('oubli_info') ?></p>
                <?php if ($erreur): ?><div class="alert alert-danger small" role="alert"><?= e($erreur) ?></div><?php endif; ?>

                <form method="post" action="">
                    <?= csrf_field() ?>
                    <div class="mb-4">
                        <label for="email" class="form-label small fw-bold text-uppercase"><?= t('email') ?></label>
                        <input id="email" type="email" name="email" class="form-control" required autocomplete="email">
                    </div>
                    <div class="d-grid"><button type="submit" class="btn btn-black rounded-5 text-uppercase"><?= t('envoyer_code') ?></button></div>
                </form>
                <div class="text-center mt-4"><a href="connexion.php" class="small text-muted text-decoration-none"><?= t('retour_connexion') ?></a></div>
<?php require __DIR__ . '/includes/auth_foot.php';
