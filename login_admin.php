<?php
require_once __DIR__ . '/admin_config.php';

if (admin_connecte()) { header('Location: admin_catalogue.php'); exit; }

$erreur = isset($_GET['expire']) ? ta('session_expired') : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['connexion'])) {
    csrf_check();
    $identifiant = trim($_POST['identifiant'] ?? '');
    $mdp         = $_POST['mot_depasse'] ?? '';

    if ($identifiant === '' || $mdp === '') {
        $erreur = ta('err_admin_fields');
    } else {
        $st = $db->prepare('SELECT id, identifiant, mot_depasse, tentatives, bloque_jusqua FROM admin_users WHERE identifiant = ?');
        $st->execute([$identifiant]);
        $admin = $st->fetch();

        if ($admin && $admin['bloque_jusqua'] && strtotime($admin['bloque_jusqua']) > time()) {
            $erreur = ta('err_admin_locked');
        } elseif ($admin && password_verify($mdp, $admin['mot_depasse'])) {
            $db->prepare('UPDATE admin_users SET tentatives = 0, bloque_jusqua = NULL WHERE id = ?')->execute([$admin['id']]);
            session_regenerate_id(true);
            $_SESSION['admin_connecte']    = true;
            $_SESSION['admin_id']          = (int)$admin['id'];
            $_SESSION['admin_identifiant'] = $admin['identifiant'];
            $_SESSION['admin_activite']    = time();
            header('Location: admin_catalogue.php');
            exit;
        } else {
            if ($admin) {                                   // 5 échecs => compte bloqué 15 minutes
                $n = (int)$admin['tentatives'] + 1;
                if ($n >= 5) {
                    $db->prepare('UPDATE admin_users SET tentatives = 0, bloque_jusqua = ? WHERE id = ?')
                       ->execute([date('Y-m-d H:i:s', time() + 900), $admin['id']]);
                } else {
                    $db->prepare('UPDATE admin_users SET tentatives = ? WHERE id = ?')->execute([$n, $admin['id']]);
                }
            } else {
                password_hash($mdp, PASSWORD_DEFAULT);      // même temps de réponse si l'identifiant n'existe pas
            }
            $erreur = ta('err_admin_login');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($langue_actuelle) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= tae('titre_login') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class' };</script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50 text-gray-900 dark:bg-gray-900 dark:text-gray-100 min-h-screen flex items-center justify-center p-4 transition-colors duration-300">

    <div class="max-w-md w-full bg-white dark:bg-gray-950 border border-gray-200 dark:border-gray-800 p-8 rounded-2xl shadow-xl">
        <div class="text-right text-xs mb-2">
            <a href="change_lang.php?lang=fr" class="text-gray-400 hover:text-pink-500">FR</a> |
            <a href="change_lang.php?lang=en" class="text-gray-400 hover:text-pink-500">EN</a>
        </div>
        <div class="text-center mb-8">
            <span class="text-3xl font-black tracking-wider text-pink-500">CFA SHOP</span>
            <h1 class="text-xl font-bold mt-3 text-gray-800 dark:text-gray-200"><?= tae('admin_space') ?></h1>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1"><?= tae('login_sub') ?></p>
        </div>

        <?php if ($erreur !== ''): ?>
            <div class="p-4 mb-4 rounded-lg bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-900/60 text-sm flex items-center gap-2 font-medium" role="alert">
                <i class="fa-solid fa-circle-exclamation"></i> <?= e($erreur) ?>
            </div>
        <?php endif; ?>

        <form action="" method="post" class="space-y-5">
            <?= csrf_field() ?>
            <div>
                <label for="identifiant" class="block text-xs uppercase font-bold tracking-wider text-gray-500 dark:text-gray-400 mb-2"><?= tae('identifiant') ?></label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400"><i class="fa-solid fa-user"></i></span>
                    <input id="identifiant" type="text" name="identifiant" required autocomplete="username"
                           class="w-full bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl pl-11 pr-4 py-3 text-sm focus:outline-none focus:border-pink-500 transition text-gray-900 dark:text-white">
                </div>
            </div>
            <div>
                <label for="mot_depasse" class="block text-xs uppercase font-bold tracking-wider text-gray-500 dark:text-gray-400 mb-2"><?= tae('mot_depasse') ?></label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400"><i class="fa-solid fa-lock"></i></span>
                    <input id="mot_depasse" type="password" name="mot_depasse" required autocomplete="current-password" placeholder="••••••••"
                           class="w-full bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl pl-11 pr-4 py-3 text-sm focus:outline-none focus:border-pink-500 transition text-gray-900 dark:text-white">
                </div>
            </div>
            <button type="submit" name="connexion"
                    class="w-full bg-pink-600 hover:bg-pink-700 text-white font-bold py-3 px-4 rounded-xl transition uppercase tracking-wider text-xs shadow-lg shadow-pink-900/20 mt-2 flex items-center justify-center gap-2">
                <i class="fa-solid fa-right-to-bracket"></i> <?= tae('login_btn') ?>
            </button>
        </form>

        <div class="text-center mt-6">
            <a href="acceuilcfa.php" class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-white transition"><i class="fa-solid fa-arrow-left mr-1"></i> <?= tae('back_site') ?></a>
        </div>
    </div>

    <script>
        try {
            var dark = localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
        } catch (e) {}
    </script>
</body>
</html>
