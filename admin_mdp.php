<?php
require_once __DIR__ . '/admin_config.php';
admin_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $actuel  = $_POST['actuel'] ?? '';
    $nouveau = $_POST['nouveau'] ?? '';
    $conf    = $_POST['confirmation'] ?? '';

    $st = $db->prepare('SELECT mot_depasse FROM admin_users WHERE id = ?');
    $st->execute([$_SESSION['admin_id']]);
    $hash = $st->fetchColumn();

    if (!$hash || !password_verify($actuel, $hash))        { flash('err', ta('err_pwd_current')); }
    elseif ($nouveau !== $conf)                            { flash('err', ta('err_pwd_diff')); }
    elseif (strlen($nouveau) < 10 || !mdp_valide($nouveau)){ flash('err', ta('err_pwd_weak')); }
    else {
        $db->prepare('UPDATE admin_users SET mot_depasse = ? WHERE id = ?')
           ->execute([password_hash($nouveau, PASSWORD_DEFAULT), $_SESSION['admin_id']]);
        session_regenerate_id(true);
        flash('ok', ta('pwd_done'));
        header('Location: admin_mdp.php');
        exit;
    }
}

$titre_page = 'titre_mdp';
$sous_titre = ['pwd_title', 'pwd_hint'];
require __DIR__ . '/admin_header.php';

$champs = [['actuel', 'pwd_current', 'current-password'], ['nouveau', 'pwd_new', 'new-password'], ['confirmation', 'pwd_confirm', 'new-password']];
?>
    <section class="bg-gray-950 p-6 rounded-xl border border-gray-800 shadow-xl max-w-md">
        <form method="post" action="admin_mdp.php" class="space-y-5">
            <?= csrf_field() ?>
            <?php foreach ($champs as [$nom, $label, $auto]): ?>
                <div>
                    <label for="<?= $nom ?>" class="block text-xs uppercase font-bold tracking-wider text-gray-400 mb-2"><?= tae($label) ?></label>
                    <input id="<?= $nom ?>" type="password" name="<?= $nom ?>" required autocomplete="<?= $auto ?>"
                           class="w-full bg-gray-900 border border-gray-800 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-pink-500 transition">
                </div>
            <?php endforeach; ?>
            <button type="submit" class="w-full bg-pink-600 hover:bg-pink-700 text-white font-bold py-3 px-4 rounded-lg transition uppercase tracking-wider text-sm shadow-lg">
                <i class="fa-solid fa-save mr-2"></i> <?= tae('pwd_save') ?>
            </button>
        </form>
    </section>
<?php require __DIR__ . '/admin_footer.php';
