<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Définir la langue actuelle
$langue_actuelle = isset($_SESSION['lang']) ? $_SESSION['lang'] : 'fr';
if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = $langue_actuelle;
}

// 2. Charger le fichier de langue (Utilisation de require pour assurer le chargement du tableau)
$chemin_lang = __DIR__ . '/lang/' . $langue_actuelle . '.php';
if (file_exists($chemin_lang)) {
    $donnees_lang = require($chemin_lang);
    $lang = is_array($donnees_lang) ? $donnees_lang : [];
} else {
    $lang = []; 
}

// 3. CONNEXION À LA BASE DE DONNÉES
try {
    $db = new PDO('mysql:host=localhost;dbname=cfashop;charset=utf8', 'root', '');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}

// Sécurisation du nom d'utilisateur (évite l'erreur "undefined index")
$nom_client = isset($_SESSION['client_nom']) ? $_SESSION['client_nom'] : ($_SESSION['lang'] == 'fr' ? 'Invité' : 'Guest');

// Fonction pour filtrer les accès abonnés
if (!function_exists('filtrerLien')) {
    function filtrerLien($pageDestination) {
        return isset($_SESSION['client_id']) ? $pageDestination : 'connexion.php';
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($_SESSION['lang']); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CFA SHOP | <?= $_SESSION['lang'] == 'fr' ? 'Accessoires' : 'Accessories'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root { --sidebar-bg: #1a1a1a; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background-color: #1a2424; }

        /* Navbar */
        .navbar { height: 80px; background: #ffffff; z-index: 1030; border-bottom: 1px solid #eee; }

        /* Carousel Header */
        .carousel-item { height: 70vh; min-height: 500px; background: #000; }
        .carousel-item img { object-fit: cover; opacity: 0.7; height: 100%; width: 100%; }
        .carousel-caption { bottom: 20%; z-index: 10; }

        /* Grid des Cards */
        .category-card { border: none; overflow: hidden; height: 450px; position: relative; border-radius: 15px; }
        .category-card img { height: 100%; width: 100%; opacity: 0.8; object-fit: cover; transition: transform 0.8s ease; }
        .category-card:hover img { transform: scale(1.05); }
        .card-overlay { position: absolute; bottom: 30px; left: 30px; z-index: 2; }
        .card-title { color: rgb(253, 6, 191); font-size: 2rem; font-weight: 800; text-transform: uppercase; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg fixed-top bg-white">
        <div class="container-fluid px-4">

            <a class="navbar-brand fw-bold fs-2 tracking-tighter" href="acceuilcfa.php">CFA SHOP</a>
            <img src="5d12ec0a5ff4272f4bdb42613a98bbbd.jpg" alt="Logo CFA SHOP" width="40" height="40" class="d-inline-block align-top me-2 ">
            
            <div class="d-none d-lg-flex flex-grow-1 justify-content-center px-4">
                <div class="input-group search-bar border rounded-pill overflow-hidden max-w-md">
    <input type="text" id="searchInput" class="form-control border-0 px-4" placeholder="<?= isset($lang['recherche_accessoire']) ? $lang['recherche_accessoire'] : (isset($lang['recherche']) ? $lang['recherche'] : 'Rechercher...'); ?>">
    <button id="searchBtn" class="btn bg-white border-0" type="button"><i class="fa-solid fa-magnifying-glass"></i></button>
</div>
            </div>

            <div class="flex items-center gap-4">
                <div class="dropdown">
                    <button class="btn btn-sm dropdown-toggle fw-bold text-uppercase" type="button" data-bs-toggle="dropdown">
                        <?= htmlspecialchars($_SESSION['lang']); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                        <li><a class="dropdown-item" href="change_lang.php?lang=fr">Français</a></li>
                        <li><a class="dropdown-item" href="change_lang.php?lang=en">English</a></li>
                    </ul>
                </div>

                <?php
                // Calcule le nombre total d'articles dans le panier
                $total_articles_panier = 0;
                if (isset($_SESSION['panier'])) {
                    foreach ($_SESSION['panier'] as $item) {
                        $total_articles_panier += $item['quantite'];
                    }
                }
                ?>

                <a href="panier.php" class="relative text-lg text-black hover:text-pink-600 transition">
                    <i class="fa-solid fa-bag-shopping text-xl"></i>
                    <span class="absolute -top-2 -right-2 bg-pink-600 text-white text-[10px] rounded-full h-4 w-4 flex items-center justify-center font-bold <?= $total_articles_panier > 0 ? 'animate-bounce' : ''; ?>">
                        <?= $total_articles_panier; ?>
                    </span>
                </a>

                <div class="relative group">
                    <button class="flex items-center gap-1 text-gray-700 dark:text-gray-300 hover:text-pink-600 transition text-lg py-2">
                        <i class="fa-solid fa-circle-user text-xl"></i>
                        <span class="text-xs font-bold text-gray-700 ms-1">
                            <?= isset($lang['hello']) ? $lang['hello'] : 'Bonjour'; ?>, <?= htmlspecialchars($nom_client); ?>
                        </span>
                    </button>

                    <div class="absolute right-0 w-48 bg-white dark:bg-gray-950 border border-gray-200 dark:border-gray-800 rounded-xl shadow-xl hidden group-hover:block z-50 pt-2">
                        <div class="py-2">
                            <a href="mes_commandes.php" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-900 transition">
                                <i class="fa-solid fa-box-open text-gray-400"></i> <?= isset($lang['suivre_commandes']) ? $lang['suivre_commandes'] : 'Suivre mes commandes'; ?>
                            </a>
                            <hr class="border-gray-200 dark:border-gray-800 my-1">
                            <?php if (isset($_SESSION['client_id'])): ?>
                                <a href="deconnexion.php" class="flex items-center gap-2 px-4 py-2 text-sm text-red-500 hover:bg-red-50 dark:hover:bg-red-950/20 transition">
                                    <i class="fa-solid fa-power-off"></i> <?= isset($lang['deconnexion']) ? $lang['deconnexion'] : 'Déconnexion'; ?>
                                </a>
                            <?php else: ?>
                                <a href="connexion.php" class="flex items-center gap-2 px-4 py-2 text-sm text-green-600 hover:bg-green-50 transition">
                                    <i class="fa-solid fa-sign-in-alt"></i> <?= $_SESSION['lang'] == 'fr' ? 'Connexion' : 'Login'; ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['client_id'])): ?>
                    <a href="deconnexion.php" class="bg-red-600 text-white px-3 py-2 text-xs font-bold uppercase tracking-widest transition hover:bg-red-700 hidden md:inline-block"><?= isset($lang['deconnexion']) ? $lang['deconnexion'] : 'Déconnexion'; ?></a>
                <?php else: ?>
                    <a href="connexion.php" class="bg-green-600 text-white px-3 py-2 text-xs font-bold uppercase tracking-widest transition hover:bg-green-700 hidden md:inline-block"><?= $_SESSION['lang'] == 'fr' ? 'Connexion' : 'Login'; ?></a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div id="headerCarousel" class="carousel slide carousel-fade pt-20" data-bs-ride="carousel" data-bs-interval="3000">
        <div class="carousel-inner">
            <div class="carousel-item active">
                <img src="Accessoires-hommes-printemps-été-2018-trucsdemec.fr-blog-lifestyle-masculin-blog-mode-homme-beauté-homme-6.jpg" alt="Collection 1">
                <div class="carousel-caption">
                    <h2 class="text-5xl md:text-7xl font-black text-white mb-6 uppercase"><?= isset($lang['titre_carousel_1']) ? $lang['titre_carousel_1'] : 'Collection 1'; ?></h2>
                    <p class="bg-white text-black px-8 py-3 font-bold uppercase tracking-widest hover:bg-black hover:text-white transition inline-block"><?= isset($lang['texte_carousel_1']) ? $lang['texte_carousel_1'] : 'Découvrir'; ?></p>
                </div>
            </div>
            <div class="carousel-item">
                <img src="496f791a49cf82d868e9b55ebcedc241.jpg" alt="Collection 2">
                <div class="carousel-caption">
                    <h2 class="text-5xl md:text-7xl font-black text-white mb-6 uppercase"><?= isset($lang['titre_carousel_2']) ? $lang['titre_carousel_2'] : 'Collection 2'; ?></h2>
                    <p class="bg-white text-black px-8 py-3 font-bold uppercase tracking-widest hover:bg-black hover:text-white transition inline-block"><?= isset($lang['texte_carousel_2']) ? $lang['texte_carousel_2'] : 'Découvrir'; ?></p>
                </div>
            </div>
            <div class="carousel-item">
                <img src="db64977bd8d6a0b458e2e2bfc162bbec.jpg" alt="Collection 3">
                <div class="carousel-caption">
                    <h2 class="text-5xl md:text-7xl font-black text-white mb-6 uppercase">BOY & GIRL</h2>
                    <p class="bg-white text-black px-8 py-3 font-bold uppercase tracking-widest hover:bg-black hover:text-white transition inline-block"><?= isset($lang['texte_carousel_3']) ? $lang['texte_carousel_3'] : 'Découvrir'; ?></p>
                </div>
            </div>
            <div class="carousel-item">
                <img src="ddda1302899163a97406928c780269c7.jpg" alt="Collection 4">
                <div class="carousel-caption">
                    <h2 class="text-5xl md:text-7xl font-black text-white mb-6 uppercase"><?= isset($lang['titre_carousel_4']) ? $lang['titre_carousel_4'] : 'TRES LEGER'; ?></h2>
                    <p class="bg-white text-black px-8 py-3 font-bold uppercase tracking-widest hover:bg-black hover:text-white transition inline-block"><?= isset($lang['texte_carousel_4']) ? $lang['texte_carousel_4'] : 'Doux et Agréable'; ?></p>
                </div>
            </div>
            <div class="carousel-item">
                <img src="9ceca8b4bed75c11116a3bd0964a8b78.jpg" alt="Collection 5">
                <div class="carousel-caption">
                    <h2 class="text-5xl md:text-7xl font-black text-white mb-6 uppercase"><?= isset($lang['titre_carousel_5']) ? $lang['titre_carousel_5'] : 'Meilleure Qualité'; ?></h2>
                    <p class="bg-white text-black px-8 py-3 font-bold uppercase tracking-widest hover:bg-black hover:text-white transition inline-block"><?= isset($lang['texte_carousel_5']) ? $lang['texte_carousel_5'] : 'Simplicité de Jeunesse'; ?></p>
                </div>
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#headerCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
        <button class="carousel-control-next" type="button" data-bs-target="#headerCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
    </div>

    <main class="container-fluid px-4 py-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            
            <?php
            // Récupérer uniquement les articles de la catégorie 'accessoires'
            $requete = $db->query("SELECT * FROM articles WHERE categorie = 'accessoires' ORDER BY id DESC");
            $articles = $requete->fetchAll();

            if (empty($articles)) {
                echo '<p class="text-white italic col-span-full text-center">' . (isset($lang['aucun_article']) ? $lang['aucun_article'] : 'Aucun article disponible pour le moment.') . '</p>';
            } else {
                foreach ($articles as $article) {
                    ?>
                    <div class="category-card group !h-[300px] article-card" data-name="<?= mb_strtolower(htmlspecialchars($article['nom']), 'UTF-8'); ?>">
                        <img src="uploads/<?= htmlspecialchars($article['image']); ?>" alt="<?= htmlspecialchars($article['nom']); ?>">
                        <div class="card-overlay !bottom-5 !left-5">
                            <h2 class="card-title !text-lg mb-1 text-white"><?= htmlspecialchars($article['nom']); ?></h2>
                            <p class="text-white font-black mb-2"><?= number_format($article['prix'], 0, ',', ' '); ?> FCFA</p>
                            <a href="ajouter_panier.php?id=<?= $article['id']; ?>" class="bg-white text-black px-4 py-1 font-bold text-[10px] uppercase rounded hover:bg-pink-600 hover:text-white transition">
                                <?= isset($lang['ajouter_panier']) ? $lang['ajouter_panier'] : 'Ajouter au panier'; ?>
                            </a>
                        </div>
                    </div>
                    <?php
                }
            }
            ?>

        </div>
    </main>

    <footer class="bg-blue-100 border-t mt-10">
        <div class="max-w-7xl mx-auto px-4 py-12 text-gray-600">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-12">
                <div>
                    <h3 class="text-lg font-bold mb-6 italic text-black">CFA SHOP</h3>
                    <p class="text-sm"><?= isset($lang['footer_desc']) ? $lang['footer_desc'] : ''; ?></p>
                    <div class="flex space-x-4 mt-6">
                        <a href="https://www.instagram.com/rodrigue_tatsinkounde" target="_blank" class="text-gray-400 hover:text-black"><i class="fa-brands fa-instagram text-xl"></i></a>
                        <a href="https://www.facebook.com/Rodrigue_cfa" target="_blank" class="text-gray-400 hover:text-black"><i class="fa-brands fa-facebook text-xl"></i></a>
                        <a href="https://wa.me/237695509631" target="_blank" class="text-gray-400 hover:text-black"><i class="fa-brands fa-whatsapp text-xl"></i></a>
                        <a href="https://www.tiktok.com/@rodrigue370" target="_blank" class="text-gray-400 hover:text-black"><i class="fa-brands fa-tiktok text-xl"></i></a>
                    </div>
                </div>
                <div>
                    <h4 class="font-bold mb-6 uppercase text-sm text-black"><?= isset($lang['footer_boutique']) ? $lang['footer_boutique'] : 'Boutique'; ?></h4>
                    <ul class="space-y-4 text-sm">
                        <li><a href="homme.php"><?= isset($lang['cat_homme']) ? $lang['cat_homme'] : 'Homme'; ?></a></li>
                        <li><a href="femme.php"><?= isset($lang['cat_femme']) ? $lang['cat_femme'] : 'Femme'; ?></a></li>
                        <li><a href="enfant.php"><?= isset($lang['cat_enfants']) ? $lang['cat_enfants'] : 'Enfants'; ?></a></li>
                        <li><a href="accessoires.php"><?= isset($lang['cat_accessoires']) ? $lang['cat_accessoires'] : 'Accessoires'; ?></a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold mb-6 uppercase text-sm text-black"><?= isset($lang['footer_support']) ? $lang['footer_support'] : 'Support'; ?></h4>
                    <ul class="space-y-4 text-sm text-gray-600">
                        <li><a href="mes_commandes.php" class="hover:text-black"><?= isset($lang['suivi_commande']) ? $lang['suivi_commande'] : 'Suivi de commande'; ?></a></li>
                        <li><a href="#" class="hover:text-black"><?= isset($lang['livraison_retours']) ? $lang['livraison_retours'] : 'Livraison & Retours'; ?></a></li>
                        <li><a href="#" class="hover:text-black"><?= isset($lang['guide_tailles']) ? $lang['guide_tailles'] : 'Guide des tailles'; ?></a></li>
                        <li><a href="#" class="hover:text-black"><?= isset($lang['contact']) ? $lang['contact'] : 'Contact'; ?></a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold mb-6 uppercase text-sm text-black"><?= isset($lang['mon_compte']) ? $lang['mon_compte'] : 'Mon Compte'; ?></h4>
                    <p class="text-xs text-gray-700 mb-2"><?= isset($lang['connecte_en_tant_que']) ? $lang['connecte_en_tant_que'] : 'Connecté en tant que :'; ?> <strong><?= htmlspecialchars($nom_client); ?></strong></p>
                    <?php if (isset($_SESSION['client_id'])): ?>
                        <a href="deconnexion.php" class="bg-red-600 text-white px-4 py-2 text-xs font-bold uppercase tracking-widest inline-block shadow"><?= isset($lang['deconnexion']) ? $lang['deconnexion'] : 'Déconnexion'; ?></a>
                    <?php else: ?>
                        <a href="connexion.php" class="bg-green-600 text-white px-4 py-2 text-xs font-bold uppercase tracking-widest inline-block shadow"><?= $_SESSION['lang'] == 'fr' ? 'Connexion' : 'Login'; ?></a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="border-t mt-12 pt-8 flex flex-col md:flex-row justify-between items-center text-xs text-black">
                <p>© 2026 CFA SHOP. <?= isset($lang['droits_reserves']) ? $lang['droits_reserves'] : 'Tous droits réservés.'; ?></p>
                <div class="flex space-x-6 mt-4 md:mt-0 italic">
                    <span><?= isset($lang['paiement_secu']) ? $lang['paiement_secu'] : 'Paiement 100% Sécurisé'; ?></span>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('searchInput');
        const searchBtn = document.getElementById('searchBtn');

        function exécuterRecherche() {
            const requête = searchInput.value.trim().toLowerCase();
            if (requête === '') return;

            const articles = document.querySelectorAll('.article-card');
            let articleTrouve = null;

            // 1. Chercher une correspondance
            for (let article of articles) {
                const nomArticle = article.getAttribute('data-name');
                if (nomArticle && nomArticle.includes(requête)) {
                    articleTrouve = article;
                    break; // On s'arrête au premier article qui correspond
                }
            }

            // 2. Si un article correspond, on scrolle et on anime
            if (articleTrouve) {
                // Défilement fluide vers l'article avec un décalage pour la navbar fixe (80px)
                const yOffset = -100; 
                const yPos = articleTrouve.getBoundingClientRect().top + window.pageYOffset + yOffset;
                
                window.scrollTo({ top: yPos, behavior: 'smooth' });

                // Effet visuel temporaire de mise en surbrillance (Flash rose)
                articleTrouve.style.transition = "all 0.3s ease-in-out";
                articleTrouve.style.ringWidth = "4px";
                articleTrouve.style.boxShadow = "0 0 25px #db2777"; // Ombre rose intense
                articleTrouve.style.transform = "scale(1.05)";

                // Réinitialisation de l'effet après 2 secondes
                setTimeout(() => {
                    articleTrouve.style.boxShadow = "none";
                    articleTrouve.style.transform = "none";
                }, 2000);

            } else {
                // Optionnel : un petit effet visuel sur l'input si rien n'est trouvé
                searchInput.classList.add('is-invalid');
                setTimeout(() => searchInput.classList.remove('is-invalid'), 1000);
            }
        }

        // Événement clic sur la loupe
        searchBtn.addEventListener('click', exécuterRecherche);

        // Événement touche "Entrée"
        searchInput.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                exécuterRecherche();
            }
        });
    });
    </script>
</body>
</html>