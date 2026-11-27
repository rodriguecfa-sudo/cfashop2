<?php
/**
 * Création / réinitialisation du compte administrateur.
 *  - Navigateur : uniquement s'il N'Y A AUCUN admin et si ADMIN_SETUP_KEY est renseignée dans admin_config.php.
 *  - Terminal   : « php creer_admin.php » (création ou réinitialisation du mot de passe d'un admin existant).
 * SUPPRIMEZ CE FICHIER DU SERVEUR dès que vous l'avez utilisé.
 */
require_once __DIR__ . '/admin_config.php';

function mdp_admin_valide(string $m): bool { return strlen($m) >= 10 && mdp_valide($m); }

function admin_enregistrer(PDO $db, string $identifiant, string $mdp): void {
    $hash = password_hash($mdp, PASSWORD_DEFAULT);
    $st = $db->prepare('SELECT id FROM admin_users WHERE identifiant = ?');
    $st->execute([$identifiant]);
    $id = $st->fetchColumn();
    if ($id) {
        $db->prepare('UPDATE admin_users SET mot_depasse = ?, tentatives = 0, bloque_jusqua = NULL WHERE id = ?')->execute([$hash, $id]);
    } else {
        $db->prepare('INSERT INTO admin_users (identifiant, mot_depasse) VALUES (?, ?)')->execute([$identifiant, $hash]);
    }
}

// ----- Mode terminal -----
if (PHP_SAPI === 'cli') {
    fwrite(STDOUT, 'Identifiant admin : ');
    $id = trim((string)fgets(STDIN));
    fwrite(STDOUT, 'Mot de passe (10 caractères min., majuscule, minuscule, chiffre, symbole) : ');
    $mdp = rtrim((string)fgets(STDIN), "\r\n");
    if ($id === '' || !mdp_admin_valide($mdp)) { fwrite(STDERR, "Identifiant vide ou mot de passe trop faible.\n"); exit(1); }
    admin_enregistrer($db, $id, $mdp);
    echo "Compte « $id » enregistré. Supprimez maintenant creer_admin.php du serveur.\n";
    exit(0);
}

// ----- Mode navigateur : premier admin uniquement -----
$nb = (int)$db->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
if (ADMIN_SETUP_KEY === '' || $nb > 0) {
    http_response_code(403);
    exit('Création désactivée. Supprimez ce fichier du serveur.');
}

$erreur = ''; $fait = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = trim($_POST['identifiant'] ?? ''); $mdp = $_POST['mdp'] ?? '';
    if (!hash_equals(ADMIN_SETUP_KEY, (string)($_POST['cle'] ?? '')))      { $erreur = 'Clé de création incorrecte.'; }
    elseif ($id === '' || mb_strlen($id) > 100)                            { $erreur = 'Identifiant invalide.'; }
    elseif ($mdp !== ($_POST['mdp_conf'] ?? ''))                           { $erreur = 'Les mots de passe ne correspondent pas.'; }
    elseif (!mdp_admin_valide($mdp))                                       { $erreur = '10 caractères minimum, avec majuscule, minuscule, chiffre et caractère spécial.'; }
    else { admin_enregistrer($db, $id, $mdp); $fait = true; }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Création du compte admin | CFA SHOP</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-gray-950 border border-gray-800 p-8 rounded-2xl shadow-xl">
        <h1 class="text-xl font-bold text-pink-500 mb-4">Créer le compte administrateur</h1>
        <?php if ($fait): ?>
            <p class="p-4 rounded-lg bg-green-950 text-green-400 border border-green-800 text-sm">Compte créé. <strong>Supprimez maintenant creer_admin.php du serveur</strong>, puis <a class="underline" href="login_admin.php">connectez-vous</a>.</p>
        <?php else: ?>
            <?php if ($erreur): ?><p class="p-3 mb-4 rounded-lg bg-red-950 text-red-400 border border-red-800 text-sm"><?= e($erreur) ?></p><?php endif; ?>
            <form method="post" class="space-y-4">
                <?= csrf_field() ?>
                <?php foreach ([['cle', 'Clé de création (admin_config.php)', 'password'], ['identifiant', 'Identifiant', 'text'], ['mdp', 'Mot de passe', 'password'], ['mdp_conf', 'Confirmer le mot de passe', 'password']] as [$n, $l, $type]): ?>
                    <div>
                        <label for="<?= $n ?>" class="block text-xs uppercase font-bold text-gray-400 mb-1"><?= e($l) ?></label>
                        <input id="<?= $n ?>" name="<?= $n ?>" type="<?= $type ?>" required autocomplete="off" class="w-full bg-gray-900 border border-gray-800 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-pink-500">
                    </div>
                <?php endforeach; ?>
                <button type="submit" class="w-full bg-pink-600 hover:bg-pink-700 text-white font-bold py-3 rounded-lg uppercase tracking-wider text-sm">Créer le compte</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
