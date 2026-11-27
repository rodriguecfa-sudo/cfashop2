<?php
/* Variables attendues : $titre_page, $sous_titre (clés de admin_lang.php) ; optionnelles : $categorie_selectionnee, $statut_filtre */
[$cnt, $cntCat] = admin_compteurs($db);
$dernier_id = (int)$db->query('SELECT COALESCE(MAX(id), 0) FROM commandes')->fetchColumn();
$page_courante          = basename($_SERVER['SCRIPT_NAME']);
$categorie_selectionnee = $categorie_selectionnee ?? '';
$statut_filtre          = $statut_filtre ?? '';
$qs                     = $_SERVER['QUERY_STRING'] ?? '';
$action_langue          = $page_courante . ($qs !== '' ? '?' . $qs : '');
?>
<!DOCTYPE html>
<html lang="<?= e($langue_actuelle) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= tae($titre_page) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-900 text-gray-100 font-sans min-h-screen flex">

<?php include __DIR__ . '/admin_sidebar.php'; ?>

<main class="flex-1 min-w-0 p-8 overflow-y-auto space-y-8">
    <header class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold"><?= tae($sous_titre[0]) ?></h1>
            <p class="text-sm text-gray-400 mt-1"><?= tae($sous_titre[1]) ?></p>
        </div>
        <div class="bg-gray-950 border border-gray-800 rounded-lg px-3 py-2 flex items-center gap-2 shadow-md">
            <i class="fa-solid fa-globe text-pink-500 text-sm"></i>
            <form action="<?= e($action_langue) ?>" method="post" id="form-langue" class="m-0">
                <?= csrf_field() ?>
                <input type="hidden" name="changer_langue" value="1">
                <select name="langue" onchange="this.form.submit()" class="bg-transparent text-sm font-semibold text-gray-300 focus:outline-none cursor-pointer pr-2">
                    <option value="fr" class="bg-gray-900" <?= $langue_actuelle === 'fr' ? 'selected' : '' ?>>Français (FR)</option>
                    <option value="en" class="bg-gray-900" <?= $langue_actuelle === 'en' ? 'selected' : '' ?>>English (EN)</option>
                </select>
            </form>
        </div>
    </header>

    <?= flash_html() ?>

    <!-- Notification de nouvelle commande (vérifiée toutes les 45 s) -->
    <div id="toast-commande" class="hidden fixed bottom-6 right-6 z-50 bg-pink-600 text-white rounded-xl shadow-2xl px-5 py-4 flex items-center gap-4">
        <i class="fa-solid fa-bell"></i>
        <span id="toast-texte" class="font-semibold text-sm"></span>
        <a href="admin_commandes.php?statut=attente" class="underline text-sm font-bold"><?= tae('toast_open') ?></a>
    </div>
    <script>
    (function () {
        let vu = <?= $dernier_id ?>;
        const titre = document.title, modele = <?= json_encode(ta('toast_new', 0), JSON_UNESCAPED_UNICODE) ?>;
        function bip() { try { const a = new (window.AudioContext || window.webkitAudioContext)(), o = a.createOscillator(); o.frequency.value = 880; o.connect(a.destination); o.start(); setTimeout(() => o.stop(), 180); } catch (e) {} }
        async function verifier() {
            try {
                const r = await fetch('admin_notif.php', { credentials: 'same-origin', cache: 'no-store' });
                if (!r.ok) return;
                const d = await r.json();
                if (d.dernier_id > vu) {
                    vu = d.dernier_id;
                    document.getElementById('toast-texte').textContent = modele.replace('0', d.dernier_id);
                    document.getElementById('toast-commande').classList.remove('hidden');
                    document.title = '(' + d.attente + ') ' + titre;
                    bip();
                }
            } catch (e) {}
        }
        setInterval(verifier, 45000);
    })();
    </script>
