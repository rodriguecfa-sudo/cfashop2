<?php
/* Variables attendues : $page_title (clé de langue), $sous_titre (clé de langue), $col (classe de largeur, ex. 'col-lg-4') */
$col = $col ?? 'col-lg-4';
?>
<!DOCTYPE html>
<html lang="<?= e($langue_actuelle) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t($page_title) ?> | CFA SHOP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-image: linear-gradient(rgba(0,0,0,.5), rgba(0,0,0,.5)), url('R.jpg');
            background-size: cover; background-position: center; background-attachment: fixed;
            min-height: 100vh; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-card { border-radius: 0; border: none; box-shadow: 0 15px 35px rgba(0,0,0,.15); }
        .btn-black { background-color: #000; color: #fff; border-radius: 0; padding: 12px; font-weight: bold; letter-spacing: 1px; border: none; }
        .btn-black:hover { background-color: #333; color: #fff; }
        .form-control, .form-select { border-radius: 0; padding: 12px; border: 1px solid #ddd; }
        .form-control:focus, .form-select:focus { border-color: #000; box-shadow: none; }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 <?= e($col) ?>">
            <div class="card login-card bg-white p-4 p-md-5">
                <div class="text-end small mb-2">
                    <a href="change_lang.php?lang=fr" class="text-decoration-none text-muted">FR</a> |
                    <a href="change_lang.php?lang=en" class="text-decoration-none text-muted">EN</a>
                </div>
                <div class="text-center mb-4">
                    <img src="5d12ec0a5ff4272f4bdb42613a98bbbd.jpg" alt="Logo CFA SHOP" width="60" height="60">
                    <h1 class="h3 fw-bold mt-2 mb-1">CFA SHOP</h1>
                    <p class="text-muted small text-uppercase mb-0"><?= t($sous_titre) ?></p>
                </div>
                <?= flash_html('bs') ?>
