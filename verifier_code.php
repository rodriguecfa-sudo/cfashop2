<?php
ob_start();
session_start();

if (!isset($_SESSION['validation_client_id'])) {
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

if (isset($_SESSION['success_flash'])) {
    $message = $_SESSION['success_flash'];
    $message_type = "success";
    unset($_SESSION['success_flash']); // Consommer le message flash
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['verifier_code'])) {
    $code_saisi = trim($_POST['code_otp']);
    $client_id = $_SESSION['validation_client_id'];

    if (!empty($code_saisi)) {
        $stmt = $pdo->prepare("SELECT id, reset_token, reset_expires_at FROM clients WHERE id = ?");
        $stmt->execute([$client_id]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($client) {
            $now = date('Y-m-d H:i:s');
            
            // Comparaison du code et de la date d'expiration
            if ($client['reset_token'] === $code_saisi && $client['reset_expires_at'] > $now) {
                $_SESSION['autorise_reinitialisation'] = true;
                header("Location: reinitialiser_mdp.php");
                exit();
            } else if ($client['reset_expires_at'] <= $now) {
                $message = "Ce code de vérification a expiré (validité de 15 min). Veuillez refaire une demande.";
                $message_type = "danger";
            } else {
                $message = "Code de vérification incorrect. Veuillez réessayer.";
                $message_type = "danger";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification du code | CFA SHOP</title>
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
        .form-control { border-radius: 0; padding: 12px; border: 1px solid #eee; text-align: center; font-size: 20px; letter-spacing: 4px; font-weight: bold; }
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
                    <p class="text-muted small text-uppercase">Vérification de sécurité</p>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?= $message_type; ?> alert-dismissible fade show text-center" role="alert">
                        <?= $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-uppercase d-block text-center">Entrez votre code à 6 chiffres</label>
                        <input type="text" name="code_otp" class="form-control" placeholder="000000" maxlength="6" required autocomplete="off">
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" name="verifier_code" class="btn btn-black rounded-5 text-uppercase">Valider le code</button>
                    </div>
                </form>

                <div class="text-center mt-4">
                    <a href="connexion.php" class="text-muted small text-decoration-none"><i class="fas fa-arrow-left"></i> Retour à la page de connexion</a>
                </div>

            </div>
        </div>
    </div>
</div>

</body>
</html>