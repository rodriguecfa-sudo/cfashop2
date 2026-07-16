<?php
session_start();

if (!isset($_SESSION['client_id'])) {
    header("Location: connexion.php");
    exit();
}

try {
    $db = new PDO('mysql:host=localhost;dbname=cfashop;charset=utf8', 'root', '');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Sécurité : On vérifie si la variable de session existe pour éviter le crash de la page
    $telephone_client = isset($_SESSION['client_telephone']) ? $_SESSION['client_telephone'] : '';

    if (empty($telephone_client)) {
        // Si le téléphone n'est pas en session, on essaie de le récupérer directement en base de données
        $reqUser = $db->prepare('SELECT telephone FROM clients WHERE id = ?');
        $reqUser->execute([$_SESSION['client_id']]);
        $user = $reqUser->fetch();
        
        if ($user) {
            $telephone_client = $user['telephone'];
            $_SESSION['client_telephone'] = $telephone_client; // On le remet en session pour la prochaine fois
        }
    }

    // On sélectionne uniquement les commandes liées à ce numéro de téléphone
    $req = $db->prepare('SELECT * FROM commandes WHERE telephone = ? ORDER BY id DESC'); 
    $req->execute([$telephone_client]);
    $mes_commandes = $req->fetchAll();

} catch (Exception $e) {
    // Affiche l'erreur proprement pour savoir exactement ce qui bloque (ex: colonne manquante)
    die('Erreur SQL : ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>CFA SHOP | Mes Commandes</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen p-6">

    <div class="max-w-4xl mx-auto">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-2xl font-black uppercase tracking-tight">Suivi de mes commandes</h1>
            <a href="acceuilcfa.php" class="text-xs font-bold uppercase text-gray-400 hover:text-white">
                <i class="fa-solid fa-arrow-left mr-1"></i> Boutique
            </a>
        </div>

        <div class="space-y-4">
            <?php if (empty($mes_commandes)): ?>
                <p class="text-gray-500 italic text-center">Vous n'avez pas encore passé de commande.</p>
            <?php else: ?>
                <?php foreach ($mes_commandes as $com): ?>
                    <div class="bg-gray-950 border border-gray-800 p-5 rounded-xl flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                        
                        <div>
                            <!-- Sécurité isset() sur les index de la table commandes pour éviter d'autres erreurs d'affichage -->
                            <span class="text-xs text-gray-500">
                                Commande #<?= isset($com['id']) ? $com['id'] : '?' ?> — 
                                <?= isset($com['date_commande']) ? date('d/m/Y à H:i', strtotime($com['date_commande'])) : 'Date inconnue' ?>
                            </span>
                            <h3 class="text-sm font-bold text-gray-300 mt-1">
                                Articles : <span class="font-normal text-gray-400"><?= isset($com['articles']) ? htmlspecialchars($com['articles']) : 'Aucun article' ?></span>
                            </h3>
                            <p class="text-pink-500 font-black mt-1">
                                <?= isset($com['total']) ? number_format($com['total'], 0, ',', ' ') : '0' ?> FCFA
                            </p>
                        </div>

                        <div class="flex items-center gap-4 w-full md:w-auto justify-between md:justify-end">
                            <?php 
                            $statut = isset($com['statut']) ? $com['statut'] : 'En attente';
                            if ($statut === 'En attente' || empty($statut)): 
                            ?>
                                <span class="bg-yellow-950/50 border border-yellow-800 text-yellow-400 px-3 py-1 rounded-full text-xs font-bold">⏳ En attente</span>
                                
                                <a href="annuler_commande.php?id=<?= $com['id'] ?>" 
                                   onclick="return confirm('Voulez-vous vraiment annuler cette commande ?');"
                                   class="bg-red-950/60 border border-red-800 text-red-400 px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-red-600 hover:text-white transition">
                                     <i class="fa-solid fa-xmark mr-1"></i> Annuler
                                </a>

                            <?php elseif ($statut === 'Annulée' || $statut === 'Refusée'): ?>
                                <span class="bg-gray-900 border border-gray-800 text-gray-500 px-3 py-1 rounded-full text-xs font-bold line-through">❌ Annulée</span>
                            <?php else: ?>
                                <span class="bg-green-950/50 border border-green-800 text-green-400 px-3 py-1 rounded-full text-xs font-bold">✅ Livrée</span>
                            <?php endif; ?>
                        </div>

                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>