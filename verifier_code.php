<?php
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['validation_client_id'])) { header('Location: connexion.php'); exit; }
$client_id = (int)$_SESSION['validation_client_id'];
$erreur = '';
$info   = !empty($_SESSION['code_envoye']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verifier_code'])) {
    csrf_check();
    $code = trim($_POST['code_otp'] ?? '');

    if (limite_atteinte('otp', 5, 900)) {
        $erreur = tr('err_code_essais');
    } else {
        limite_noter('otp');
        $st = $db->prepare('SELECT email, reset_token, reset_expires_at, reset_tentatives FROM clients WHERE id = ?');
        $st->execute([$client_id]);
        $client = $st->fetch();

        $valide = $client && $client['reset_token'] && strtotime($client['reset_expires_at']) > time();

        if ($valide && (int)$client['reset_tentatives'] >= 5) {
            // Limite par compte (impossible à contourner en changeant de session) : on désactive le code
            $db->prepare('UPDATE clients SET reset_token = NULL, reset_expires_at = NULL, reset_tentatives = 0 WHERE id = ?')->execute([$client_id]);
            $erreur = tr('err_code_essais');
        } elseif ($valide && preg_match('/^[0-9]{6}$/', $code) && hash_equals($client['reset_token'], hash('sha256', $code))) {
            $db->prepare('UPDATE clients SET reset_token = NULL, reset_expires_at = NULL, reset_tentatives = 0 WHERE id = ?')->execute([$client_id]);
            session_regenerate_id(true);
            $_SESSION['recup_email'] = $client['email'];
            unset($_SESSION['validation_client_id'], $_SESSION['code_envoye'], $_SESSION['lim']['otp']);
            header('Location: modifier_mdp.php');
            exit;
        } else {
            if ($valide) {
                $db->prepare('UPDATE clients SET reset_tentatives = reset_tentatives + 1 WHERE id = ?')->execute([$client_id]);
            }
            $erreur = tr('err_code');          // même message : code faux, expiré ou compte inexistant
        }
    }
}

$page_title = 'page_verif';
$sous_titre = 'verif_titre';
$col        = 'col-lg-4';
require __DIR__ . '/includes/auth_head.php';
?>
                <?php if ($info && !$erreur): ?><div class="alert alert-info small mt-3" role="alert"><?= t('code_envoye_info') ?></div><?php endif; ?>
                <?php if ($erreur): ?><div class="alert alert-danger small text-center mt-3" role="alert"><?= e($erreur) ?></div><?php endif; ?>

                <form method="post" action="" class="mt-3">
                    <?= csrf_field() ?>
                    <div class="mb-4">
                        <input type="text" name="code_otp" class="form-control text-center fs-3" style="letter-spacing:5px" placeholder="000000"
                               maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code" required>
                    </div>
                    <div class="d-grid"><button type="submit" name="verifier_code" class="btn btn-black rounded-5 text-uppercase"><?= t('verifier_code') ?></button></div>
                </form>
                <div class="text-center mt-4"><a href="connexion.php" class="small text-muted text-decoration-none"><?= t('retour_connexion') ?></a></div>
<?php require __DIR__ . '/includes/auth_foot.php';
