<?php
ob_start();
session_start();

if (!isset($_SESSION['validation_client_id']) || !isset($_SESSION['autorise_reinitialisation'])) {
    header("Location: connexion.php");
    exit();
}

$host = 'localhost';
$db   = 'cfashop';
$user = 'root';
$pass = '';

$message = "";
$message_type = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['reinit_mdp'])) {
    $nouveau_mdp = $_POST['nouveau_mdp'];
    $confirme_mdp = $_POST['confirme_mdp'];
    $client_id = $_SESSION['validation_client_id'];

    if (!empty($nouveau_mdp) && !empty($confirme_mdp)) {
        if ($nouveau_mdp === $confirme_mdp) {
            if (strlen($nouveau_mdp) >= 6) {
                // Hachage sécurisé du nouveau mot de passe
                $mdp_hache = password_hash($nouveau_mdp, PASSWORD_BCRYPT);

                // Mise à jour de l'utilisateur et nettoyage des jetons de sécurité
                $update = $pdo->prepare("UPDATE clients SET mot_de_passe = ?, reset_token = NULL, reset_expires_at = NULL, reset_channel = NULL WHERE id = ?");
                $update->execute([$mdp_hache, $client_id]);

                // Suppression des sessions de récupération
                unset($_SESSION['validation_client_id']);
                unset($_SESSION['autorise_reinitialisation']);

                header("Location: connexion.php?status=reset_success");
                exit();
            } else {
                $message = "Le mot de passe doit contenir au moins 6 caractères.";
                $message_type = "danger";
            }
        } else {
            $message = "Les deux mots de passe ne correspondent pas.";
            $message_type = "danger";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialiser le mot de passe | CFA SHOP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { 
            background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('R.JPG');
            background-size: cover; background-position: center; background-attachment: fixed; min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        }
        .login-card { border-radius: 0; border: none; box-shadow: 0 15px 35px rgba(0,0,0,0.05); }
        .btn-black { background-color: #000; color: #fff; border-radius: 0; padding: 12px; font-weight: bold; border: none; }
        .btn-black:hover { background-color: #333; color: #fff; }
        .form-control { border-radius: 0; padding: 12px; border: 1px solid #eee; }
        .form-control:focus { border-color: #000; box-shadow: none; }
    </style>
</head>
<body>

<div class="container py-5 mt-md-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-6 col-lg-4">
            <div class="card login-card bg-white p-4 p-md-5">
                
                <div class="text-center mb-4">
                    <h2 class="fw-bold tracking-tighter mb-1">CFA SHOP</h2> 
                    <p class="text-muted small text-uppercase">Nouveau mot de passe</p>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?= $message_type; ?> alert-dismissible fade show" role="alert">
                        <?= $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-uppercase">Nouveau mot de passe</label>
                        <input type="password" name="nouveau_mdp" class="form-control" placeholder="••••••••" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold text-uppercase">Confirmez le mot de passe</label>
                        <input type="password" name="confirme_mdp" class="form-control" placeholder="••••••••" required>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" name="reinit_mdp" class="btn btn-black rounded-5 text-uppercase">Modifier le mot de passe</button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

</body>
</html>