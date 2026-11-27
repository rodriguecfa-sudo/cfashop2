<?php
require_once __DIR__ . '/config.php';

// Accessible uniquement après validation du code (voir verifier_code.php)
if (empty($_SESSION['recup_email'])) { header('Location: connexion.php'); exit; }

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $mdp      = $_POST['mdp'] ?? '';
    $mdp_conf = $_POST['mdp_conf'] ?? '';

    if ($mdp !== $mdp_conf)      { $erreur = tr('err_mdp_diff'); }
    elseif (!mdp_valide($mdp))   { $erreur = tr('err_mdp_faible'); }
    else {
        $db->prepare('UPDATE clients SET mot_de_passe = ?, reset_token = NULL, reset_expires_at = NULL WHERE email = ?')
           ->execute([password_hash($mdp, PASSWORD_DEFAULT), $_SESSION['recup_email']]);
        unset($_SESSION['recup_email']);
        session_regenerate_id(true);
        flash('ok', tr('mdp_modifie'));
        header('Location: connexion.php');
        exit;
    }
}

$page_title = 'page_nouveau_mdp';
$sous_titre = 'nouveau_mdp_titre';
$col        = 'col-lg-4';
require __DIR__ . '/includes/auth_head.php';
?>
                <?php if ($erreur): ?><div class="alert alert-danger small mt-3" role="alert"><?= e($erreur) ?></div><?php endif; ?>

                <form method="post" action="" class="mt-3">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="mdp" class="form-label small fw-bold text-uppercase"><?= t('nouveau_mdp') ?></label>
                        <input id="mdp" type="password" name="mdp" class="form-control" placeholder="••••••••"
                               pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}" title="<?= t('title_mdp') ?>" required autocomplete="new-password">
                    </div>
                    <div class="mb-4">
                        <label for="mdp_conf" class="form-label small fw-bold text-uppercase"><?= t('conf_mdp') ?></label>
                        <input id="mdp_conf" type="password" name="mdp_conf" class="form-control" placeholder="••••••••" required autocomplete="new-password">
                    </div>
                    <div class="d-grid"><button type="submit" class="btn btn-black rounded-5 text-uppercase"><?= t('enregistrer') ?></button></div>
                </form>
<?php require __DIR__ . '/includes/auth_foot.php';
