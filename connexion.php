<?php
ob_start();
session_start();

if (isset($_SESSION['client_id'])) {
    header("Location: acceuilcfa.php");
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

if (isset($_GET['status']) && $_GET['status'] === 'reset_success') {
    $message = "Votre mot de passe a bien été mis à jour. Vous pouvez vous connecter.";
    $message_type = "success";
}

// TRAITEMENT DE LA DEMANDE DE RÉCUPÉRATION (EMAIL OU SMS)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['recuperation_mdp'])) {
    $canal = $_POST['canal_recup']; 
    $identifiant = trim($_POST['identifiant_recup']);
    
    if (!empty($identifiant)) {
        if ($canal === 'email') {
            $stmt = $pdo->prepare("SELECT id, email, nom_complet FROM clients WHERE email = ?");
        } else {
            $stmt = $pdo->prepare("SELECT id, email, telephone, nom_complet FROM clients WHERE telephone = ?");
        }
        
        $stmt->execute([$identifiant]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($client) {
            $code_otp = random_int(100000, 999999);
            $expire_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            
            $update = $pdo->prepare("UPDATE clients SET reset_token = ?, reset_expires_at = ?, reset_channel = ? WHERE id = ?");
            $update->execute([$code_otp, $expire_at, $canal, $client['id']]);
            
            $envoi_reussi = false;
            $message_simule = ""; 
            
            if ($canal === 'email') {
                require 'phpmailer/Exception.php';
                require 'phpmailer/PHPMailer.php';
                require 'phpmailer/SMTP.php';

                $mail = new PHPMailer\PHPMailer\PHPMailer(true);

                try {
                    $mail->isSMTP();
                    $mail->Host = gethostbyname('smtp.brevo.com'); 
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'ton_adresse_email@exemple.com'; // À configurer
                    $mail->Password   = 'vrai_mot_de_passe_ou_cle_api';   // À configurer
                    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587; 

                    $mail->setFrom('no-reply@cfashop.com', 'CFA SHOP');
                    $mail->addAddress($client['email'], $client['nom_complet']);

                    $mail->isHTML(true);
                    $mail->CharSet = 'UTF-8';
                    $mail->Subject = "CFA SHOP - Code de récupération";
                    $mail->Body    = "
                        <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #eee;'>
                            <h2 style='color: #000;'>CFA SHOP</h2>
                            <p>Bonjour <b>" . htmlspecialchars($client['nom_complet']) . "</b>,</p>
                            <p>Vous avez demandé la réinitialisation de votre mot de passe.</p>
                            <p>Voici votre code de vérification unique (valable 15 minutes) :</p>
                            <div style='background: #f4f4f4; padding: 15px; font-size: 24px; font-weight: bold; text-align: center; letter-spacing: 5px; margin: 20px 0;'>
                                " . $code_otp . "
                            </div>
                            <p style='color: #666; font-size: 12px;'>Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer cet email.</p>
                        </div>
                    ";
                    
                    $mail->SMTPOptions = array(
                        'ssl' => array(
                            'verify_peer' => false,
                            'verify_peer_name' => false,
                            'allow_self_signed' => true
                        )
                    );

                    $mail->send();
                    $envoi_reussi = true;
                } catch (Exception $e) {
                    $envoi_reussi = false;
                    $message = "Erreur technique PHPMailer : " . $mail->ErrorInfo;
                    $message_type = "danger";
                }
            } else {
                // Simulation SMS
                $envoi_reussi = true;
                $message_simule = "SMS envoyé au " . $client['telephone'] . " (Code : <b>$code_otp</b>)";
            }
            
            if ($envoi_reussi) {
                $_SESSION['validation_client_id'] = $client['id'];
                $_SESSION['success_flash'] = "Un code de vérification vous a été envoyé par " . ($canal === 'email' ? 'l\'adresse email' : 'SMS') . ".";
                if (!empty($message_simule)) {
                    $_SESSION['success_flash'] .= "<br><small class='text-muted'>" . $message_simule . "</small>";
                }
                header("Location: verifier_code.php");
                exit();
            } else {
                if (empty($message)) {
                    $message = "Impossible d'envoyer le code de vérification. Veuillez réessayer.";
                    $message_type = "danger";
                }
            }
        } else {
            $message = "Aucun compte ne correspond à ces informations.";
            $message_type = "danger";
        }
    }
}

// Connexion classique
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['connexion'])) {
    $email = trim($_POST['email']);
    $mdp = $_POST['mdp'];

    if (!empty($email) && !empty($mdp)) {
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE email = ?");
        $stmt->execute([$email]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($client && password_verify($mdp, $client['mot_de_passe'])) {
            $_SESSION['client_id'] = $client['id'];
            $_SESSION['client_nom'] = $client['nom_complet'];
            $_SESSION['client_email'] = $client['email'];
            header("Location: acceuilcfa.php");
            exit();
        } else {
            $message = "Adresse email ou mot de passe incorrect.";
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
    <title>Connexion | CFA SHOP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { 
            background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('R.JPG');
            background-size: cover; background-position: center; background-attachment: fixed; min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        }
        .login-card { border-radius: 0; border: none; box-shadow: 0 15px 35px rgba(0,0,0,0.05); }
        .btn-black { background-color: #000; color: #fff; border-radius: 0; padding: 12px; font-weight: bold; border: none; }
        .btn-black:hover { background-color: #333; color: #fff; }
        .form-control, .form-select { border-radius: 0; padding: 12px; border: 1px solid #eee; }
        .form-control:focus, .form-select:focus { border-color: #000; box-shadow: none; }
        .link-muted { color: #6c757d; text-decoration: none; font-size: 0.85rem; }
        .link-muted:hover { color: #000; text-decoration: underline; }
        .modal-content { border-radius: 0; border: none; }
    </style>
</head>
<body>

<div class="container py-5 mt-md-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-6 col-lg-4">
            <div class="card login-card bg-white p-4 p-md-5">
                
                <div class="text-center mb-5">
                    <h2 class="fw-bold tracking-tighter mb-1">CFA SHOP</h2> 
                    <img src="5d12ec0a5ff4272f4bdb42613a98bbbd.jpg" alt="Logo CFA SHOP" width="80" height="80" class="d-inline-block align-top me-2">
                    <p class="text-muted small text-uppercase">Heureux de vous revoir</p>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?= $message_type; ?> alert-dismissible fade show" role="alert">
                        <?= $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-uppercase">Adresse Email</label>
                        <input type="email" name="email" class="form-control" placeholder="votre@email.com" required>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <label class="form-label small fw-bold text-uppercase">Mot de passe</label>
                            <a href="#" class="link-muted italic" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal">Oublié ?</a>
                        </div>
                        <input type="password" name="mdp" class="form-control" placeholder="••••••••" required>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" name="connexion" class="btn btn-black rounded-5 text-uppercase">Se connecter</button>
                    </div>
                </form>

                <div class="text-center mt-5">
                    <p class="small mb-0 text-muted">Pas encore de compte ?</p>
                    <a href="inscription.php" class="text-black fw-bold text-decoration-none">CRÉER UN COMPTE</a>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Modal Récupération -->
<div class="modal fade text-dark" id="forgotPasswordModal" tabindex="-1" aria-labelledby="forgotPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-3">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold text-uppercase tracking-tight" id="forgotPasswordModalLabel">Récupération de compte</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <p class="text-muted small">Choisissez votre méthode de récupération pour recevoir votre code à 6 chiffres.</p>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold">METHODE D'ENVOI</label>
                        <select name="canal_recup" id="canalSelect" class="form-select" onchange="adaptPlaceholder()" required>
                            <option value="email">Adresse Email</option>
                            <option value="phone">Numéro de téléphone</option>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold" id="labelIdentifiant">VOTRE ADRESSE EMAIL</label>
                        <input type="text" name="identifiant_recup" id="inputIdentifiant" class="form-control" placeholder="nom@exemple.com" required>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-sm btn-light rounded-0" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="recuperation_mdp" class="btn btn-sm btn-dark rounded-0 px-3">Envoyer le code</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function adaptPlaceholder() {
        const canal = document.getElementById('canalSelect').value;
        const label = document.getElementById('labelIdentifiant');
        const input = document.getElementById('inputIdentifiant');
        
        if(canal === 'email') {
            label.innerText = "VOTRE ADRESSE EMAIL";
            input.placeholder = "nom@exemple.com";
            input.type = "email";
        } else {
            label.innerText = "VOTRE NUMERO DE TELEPHONE";
            input.placeholder = "Ex: 6XXXXXXXX";
            input.type = "tel";
        }
    }
</script>
</body>
</html>