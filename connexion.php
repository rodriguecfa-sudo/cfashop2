<?php
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['client_id'])) { header('Location: acceuilcfa.php'); exit; }

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['connexion'])) {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $mdp   = $_POST['mdp'] ?? '';

    if (limite_atteinte('login', 5, 600)) {
        $erreur = tr('err_trop_essais');
    } elseif ($email === '' || $mdp === '') {
        $erreur = tr('err_champs');
    } else {
        $st = $db->prepare('SELECT id, nom_complet, email, mot_de_passe FROM clients WHERE email = ?');
        $st->execute([$email]);
        $client = $st->fetch();

        if ($client && password_verify($mdp, $client['mot_de_passe'])) {
            session_regenerate_id(true);                       // protège contre la fixation de session
            unset($_SESSION['lim']['login']);
            $_SESSION['client_id']    = (int)$client['id'];
            $_SESSION['client_nom']   = $client['nom_complet'];
            $_SESSION['client_email'] = $client['email'];
            header('Location: acceuilcfa.php');
            exit;
        }
        limite_noter('login');
        $erreur = tr('err_login');
    }
}

$page_title = 'page_connexion';
$sous_titre = 'bienvenue_retour';
$col        = 'col-lg-4';
require __DIR__ . '/includes/auth_head.php';
?>
                <?php if ($erreur): ?><div class="alert alert-danger small" role="alert"><?= e($erreur) ?></div><?php endif; ?>

                <form method="post" action="" class="mt-4">
                    <?= csrf_field() ?>
                    <div class="mb-4">
                        <label for="email" class="form-label small fw-bold text-uppercase"><?= t('email') ?></label>
                        <input id="email" type="email" name="email" class="form-control" placeholder="votre@email.com" value="<?= e($_POST['email'] ?? '') ?>" required autocomplete="email">
                    </div>
                    <div class="mb-4">
                        <div class="d-flex justify-content-between">
                            <label for="mdp" class="form-label small fw-bold text-uppercase"><?= t('mdp') ?></label>
                            <a href="mot_de_passe_oublie.php" class="small text-muted"><?= t('oublie') ?></a>
                        </div>
                        <input id="mdp" type="password" name="mdp" class="form-control" placeholder="••••••••" required autocomplete="current-password">
                    </div>
                    <div class="d-grid">
                        <button type="submit" name="connexion" class="btn btn-black rounded-5 text-uppercase"><?= t('se_connecter') ?></button>
                    </div>
                </form>

                <div class="text-center mt-4">
                    <p class="small mb-0 text-muted"><?= t('pas_de_compte') ?></p>
                    <a href="inscription.php" class="text-black fw-bold text-decoration-none text-uppercase"><?= t('creer_compte') ?></a>
                </div>
<?php require __DIR__ . '/includes/auth_foot.php';
