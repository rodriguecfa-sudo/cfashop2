<?php
require_once __DIR__ . '/admin_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // déconnexion uniquement par formulaire (jeton CSRF)
    csrf_check();
    admin_deconnecter();
}
header('Location: login_admin.php');
exit;
