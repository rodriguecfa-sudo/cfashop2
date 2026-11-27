<?php
/* Variables attendues avant l'include : $page_title (clé de langue), $theme ('dark' ou 'light') */
$theme     = $theme ?? 'dark';
$bg        = $theme === 'light' ? '#fcfdfd' : '#1a2424';
$connecte  = !empty($_SESSION['client_id']);
$nb_panier = panier_nombre();
?>
<!DOCTYPE html>
<html lang="<?= e($langue_actuelle) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CFA SHOP | <?= t($page_title ?? 'page_accueil') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background-color: <?= $bg ?>; padding-top: 80px; }
        .navbar { height: 80px; background: #fff; z-index: 1030; border-bottom: 1px solid #eee; }
        .carousel-item { height: 70vh; min-height: 500px; background: #000; }
        .carousel-item img { object-fit: cover; opacity: .7; height: 100%; width: 100%; }
        .carousel-caption { bottom: 20%; z-index: 10; }
        .category-card { border: none; overflow: hidden; height: 450px; position: relative; border-radius: 15px; background: #111; }
        .category-card img { height: 100%; width: 100%; object-fit: cover; transition: transform .8s ease; }
        .category-card:hover img { transform: scale(1.05); }
        .category-card .shade { position: absolute; inset: 0; background: linear-gradient(to top, rgba(0,0,0,.78), transparent 60%); z-index: 1; }
        .card-overlay { position: absolute; bottom: 30px; left: 30px; z-index: 2; }
        .card-title { color: #fff; font-size: 2rem; font-weight: 800; text-transform: uppercase; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg fixed-top bg-white">
    <div class="container-fluid px-4">
        <a class="navbar-brand d-flex align-items-center fw-bold fs-2" href="acceuilcfa.php">
            <img src="5d12ec0a5ff4272f4bdb42613a98bbbd.jpg" alt="Logo CFA SHOP" width="40" height="40" class="me-2">
            CFA SHOP
        </a>

        <form action="recherche.php" method="get" role="search" class="d-none d-lg-flex flex-grow-1 justify-content-center px-4">
            <div class="input-group border rounded-pill overflow-hidden" style="max-width:28rem">
                <input type="search" name="q" class="form-control border-0 px-4" maxlength="80"
                       value="<?= e($_GET['q'] ?? '') ?>" placeholder="<?= t('recherche') ?>">
                <button class="btn bg-white border-0" type="submit" aria-label="<?= t('recherche') ?>"><i class="fa-solid fa-magnifying-glass"></i></button>
            </div>
        </form>

        <div class="d-flex align-items-center gap-3">
            <div class="dropdown">
                <button class="btn btn-sm dropdown-toggle fw-bold text-uppercase" type="button" data-bs-toggle="dropdown"><?= e($langue_actuelle) ?></button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                    <li><a class="dropdown-item" href="change_lang.php?lang=fr">Français</a></li>
                    <li><a class="dropdown-item" href="change_lang.php?lang=en">English</a></li>
                </ul>
            </div>

            <a href="panier.php" class="relative text-black hover:text-pink-600 transition" aria-label="<?= t('mon_panier') ?>">
                <i class="fa-solid fa-bag-shopping text-xl"></i>
                <span class="absolute -top-2 -right-2 bg-pink-600 text-white text-[10px] rounded-full h-4 w-4 flex items-center justify-center font-bold <?= $nb_panier > 0 ? 'animate-bounce' : '' ?>"><?= $nb_panier ?></span>
            </a>

            <?php if ($connecte): ?>
                <div class="dropdown">
                    <button class="btn btn-sm d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown">
                        <i class="fa-solid fa-circle-user fs-5"></i>
                        <span class="d-none d-md-inline small fw-bold"><?= t('hello') ?>, <?= e($_SESSION['client_nom'] ?? '') ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                        <li><a class="dropdown-item" href="mes_commandes.php"><i class="fa-solid fa-box-open text-secondary me-2"></i><?= t('suivre_commandes') ?></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="deconnexion.php"><i class="fa-solid fa-power-off me-2"></i><?= t('deconnexion') ?></a></li>
                    </ul>
                </div>
            <?php else: ?>
                <a href="connexion.php" class="small fw-bold text-dark text-decoration-none"><?= t('connexion') ?></a>
                <a href="inscription.php" class="btn btn-dark btn-sm rounded-pill px-3"><?= t('inscription') ?></a>
            <?php endif; ?>
        </div>
    </div>
</nav>
