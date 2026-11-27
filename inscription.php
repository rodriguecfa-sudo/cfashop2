<?php
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['client_id'])) { header('Location: acceuilcfa.php'); exit; }

$erreur = '';
$old = ['nom_complet' => '', 'ville' => '', 'email' => '', 'telephone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['inscription'])) {
    csrf_check();
    $nom        = trim($_POST['nom_complet'] ?? '');
    $ville      = mb_strtoupper(trim($_POST['ville'] ?? ''));
    $email      = trim($_POST['email'] ?? '');
    $tel        = normaliser_telephone($_POST['telephone'] ?? '');
    $mdp        = $_POST['mdp'] ?? '';
    $mdp_conf   = $_POST['mdp_conf'] ?? '';
    $newsletter = isset($_POST['newsletter']) ? 1 : 0;
    $old = ['nom_complet' => $nom, 'ville' => $ville, 'email' => $email, 'telephone' => $tel];

    if (mb_strlen($nom) < 2 || mb_strlen($nom) > 150)                  { $erreur = tr('err_nom'); }
    elseif (!in_array($ville, VILLES_CAMEROUN, true))                   { $erreur = tr('err_ville_inv'); }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) { $erreur = tr('err_email_inv'); }
    elseif (!telephone_valide($tel))                                    { $erreur = tr('err_tel'); }
    elseif (empty($_POST['cgv']))                                          { $erreur = tr('err_cgv'); }
    elseif ($mdp !== $mdp_conf)                                         { $erreur = tr('err_mdp_diff'); }
    elseif (!mdp_valide($mdp))                                          { $erreur = tr('err_mdp_faible'); }
    else {
        $st = $db->prepare('SELECT 1 FROM clients WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetchColumn()) {
            $erreur = tr('err_email_pris');
        } else {
            $st = $db->prepare('SELECT 1 FROM clients WHERE telephone = ?');
            $st->execute([$tel]);
            if ($st->fetchColumn()) {
                $erreur = tr('err_tel_pris');
            } else {
                try {
                    $db->prepare('INSERT INTO clients (nom_complet, ville, email, telephone, mot_de_passe, newsletter) VALUES (?,?,?,?,?,?)')
                       ->execute([$nom, $ville, $email, $tel, password_hash($mdp, PASSWORD_DEFAULT), $newsletter]);

                    session_regenerate_id(true);               // connexion automatique
                    $_SESSION['client_id']    = (int)$db->lastInsertId();
                    $_SESSION['client_nom']   = $nom;
                    $_SESSION['client_email'] = $email;
                    header('Location: acceuilcfa.php');
                    exit;
                } catch (PDOException $e) {
                    error_log('CFASHOP inscription : ' . $e->getMessage());
                    $erreur = ($e->getCode() === '23000') ? tr('err_email_pris') : tr('err_inscription');
                }
            }
        }
    }
}

$page_title = 'page_inscription';
$sous_titre = 'creez_compte_titre';
$col        = 'col-lg-5';
$extra_js   = <<<'JS'
<script>
function togglePassword(id, btn) {
    var input = document.getElementById(id), icon = btn.querySelector('i');
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    icon.className = show ? 'fa-solid fa-eye text-muted' : 'fa-solid fa-eye-slash text-muted';
}
</script>
JS;
require __DIR__ . '/includes/auth_head.php';
?>
                <?php if ($erreur): ?><div class="alert alert-danger small" role="alert"><?= e($erreur) ?></div><?php endif; ?>

                <form method="post" action="" class="mt-4">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="nom_complet" class="form-label small fw-bold text-uppercase"><?= t('nom_complet') ?></label>
                        <input id="nom_complet" type="text" name="nom_complet" class="form-control" maxlength="150" value="<?= e($old['nom_complet']) ?>" placeholder="<?= t('ph_nom') ?>" required autocomplete="name">
                    </div>
                    <div class="mb-3">
                        <label for="ville" class="form-label small fw-bold text-uppercase"><?= t('ville') ?></label>
                        <select id="ville" name="ville" class="form-select" required>
                            <option value="" disabled <?= $old['ville'] === '' ? 'selected' : '' ?>><?= t('choisir_ville') ?></option>
                            <?php foreach (VILLES_CAMEROUN as $v): ?>
                                <option value="<?= e($v) ?>" <?= $v === $old['ville'] ? 'selected' : '' ?>><?= e($v) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label small fw-bold text-uppercase"><?= t('email') ?></label>
                        <input id="email" type="email" name="email" class="form-control" maxlength="150" value="<?= e($old['email']) ?>" placeholder="nom@exemple.com" required autocomplete="email">
                    </div>
                    <div class="mb-3">
                        <label for="telephone" class="form-label small fw-bold text-uppercase"><?= t('tel') ?></label>
                        <input id="telephone" type="tel" name="telephone" class="form-control" value="<?= e($old['telephone']) ?>" placeholder="<?= t('ph_tel_court') ?>"
                               pattern="[26][0-9]{8}" title="<?= t('title_tel') ?>" inputmode="numeric" required autocomplete="tel-national">
                    </div>
                    <div class="mb-3">
                        <label for="passwordMain" class="form-label small fw-bold text-uppercase"><?= t('mdp') ?></label>
                        <div class="input-group">
                            <input id="passwordMain" type="password" name="mdp" class="form-control" placeholder="••••••••"
                                   pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}" title="<?= t('title_mdp') ?>" required autocomplete="new-password">
                            <span class="input-group-text bg-white" style="cursor:pointer" onclick="togglePassword('passwordMain', this)"><i class="fa-solid fa-eye-slash text-muted"></i></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="passwordConfirm" class="form-label small fw-bold text-uppercase"><?= t('conf_mdp') ?></label>
                        <div class="input-group">
                            <input id="passwordConfirm" type="password" name="mdp_conf" class="form-control" placeholder="••••••••" required autocomplete="new-password">
                            <span class="input-group-text bg-white" style="cursor:pointer" onclick="togglePassword('passwordConfirm', this)"><i class="fa-solid fa-eye-slash text-muted"></i></span>
                        </div>
                    </div>
                    <div class="mb-4 form-check">
                        <input type="checkbox" name="newsletter" class="form-check-input" id="newsletter">
                        <label class="form-check-label small text-muted" for="newsletter"><?= t('newsletter_txt') ?></label>
                    </div>
                    <div class="mb-4 form-check">
                        <input type="checkbox" name="cgv" class="form-check-input" id="cgv" required>
                        <label class="form-check-label small text-muted" for="cgv"><?= t('consent_avant') ?><a href="info.php?p=cgv" target="_blank" rel="noopener"><?= t('cgv') ?></a><?= t('consent_et') ?><a href="info.php?p=confidentialite" target="_blank" rel="noopener"><?= t('privacy') ?></a>.</label>
                    </div>
                    <div class="d-grid">
                        <button type="submit" name="inscription" class="btn btn-black rounded-5 text-uppercase"><?= t('inscription') ?></button>
                    </div>
                </form>

                <div class="text-center mt-4">
                    <p class="small mb-0"><?= t('deja_inscrit') ?> <a href="connexion.php" class="text-black fw-bold"><?= t('se_connecter') ?></a></p>
                </div>
<?php require __DIR__ . '/includes/auth_foot.php';
