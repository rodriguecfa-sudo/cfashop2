<?php
require_once __DIR__ . '/admin_config.php';
admin_require();

$categorie_selectionnee = in_array($_GET['cat'] ?? '', CATEGORIES_ADMIN, true) ? $_GET['cat'] : '';
$retour = 'admin_catalogue.php' . ($categorie_selectionnee !== '' ? '?cat=' . $categorie_selectionnee : '');

$mode_edition   = false;
$art_a_modifier = null;
$form     = ['nom' => '', 'categorie' => $categorie_selectionnee ?: 'homme', 'prix' => '', 'description' => ''];
$form_var = [['', '', '0']];                       // lignes [taille, couleur, stock] affichées dans le formulaire

// ---------- Actions (POST + CSRF uniquement) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'supprimer') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $db->prepare('SELECT image FROM articles WHERE id = ?');
        $st->execute([$id]);
        $image = $st->fetchColumn();
        if ($image !== false) {
            $db->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]);      // les variantes sont supprimées en cascade
            supprimer_image($image);
            flash('ok', ta('msg_deleted'));
        } else {
            flash('err', ta('msg_not_found'));
        }
        header('Location: ' . $retour);
        exit;
    }

    if ($action === 'ajouter' || $action === 'modifier') {
        $id   = (int)($_POST['id_article'] ?? 0);
        $nom  = trim($_POST['nom'] ?? '');
        $cat  = $_POST['categorie'] ?? '';
        $prix = filter_var($_POST['prix'] ?? '', FILTER_VALIDATE_INT);
        $desc = trim($_POST['description'] ?? '');
        [$variantes, $cleVar, $brutes] = lire_variantes();
        $form     = ['nom' => $nom, 'categorie' => $cat, 'prix' => $_POST['prix'] ?? '', 'description' => $desc];   // réaffichés en cas d'erreur
        $form_var = $brutes ?: [['', '', '0']];

        $existant = null;
        if ($action === 'modifier') {
            $st = $db->prepare('SELECT * FROM articles WHERE id = ?');
            $st->execute([$id]);
            $existant = $st->fetch() ?: null;
            $mode_edition = $existant !== null;
            $art_a_modifier = $existant;
        }

        $cleErreur = null;
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 255)              { $cleErreur = 'msg_name_error'; }
        elseif (!in_array($cat, CATEGORIES_ADMIN, true))               { $cleErreur = 'msg_cat_error'; }
        elseif ($prix === false || $prix < 1 || $prix > 100000000)     { $cleErreur = 'msg_price_error'; }
        elseif (mb_strlen($desc) > 2000)                               { $cleErreur = 'msg_desc_error'; }
        elseif ($cleVar !== null)                                      { $cleErreur = $cleVar; }
        elseif ($action === 'modifier' && !$existant)                  { $cleErreur = 'msg_not_found'; }

        if ($cleErreur === null) {
            $fichier   = $_FILES['image'] ?? [];
            $aUneImage = ($fichier['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            $nouvelle  = null;

            if ($action === 'ajouter' || $aUneImage) {                       // image obligatoire à l'ajout, facultative à la modification
                [$nouvelle, $cleErreur] = enregistrer_image($fichier);
            }

            if ($cleErreur === null) {
                try {
                    $db->beginTransaction();
                    if ($action === 'ajouter') {
                        $db->prepare('INSERT INTO articles (nom, categorie, prix, image, description) VALUES (?,?,?,?,?)')->execute([$nom, $cat, $prix, $nouvelle, $desc]);
                        $articleId = (int)$db->lastInsertId();
                    } else {
                        $articleId = (int)$existant['id'];
                        $nomImage  = $nouvelle ?? $existant['image'];        // l'ancienne image vient de la BASE, jamais du formulaire
                        $db->prepare('UPDATE articles SET nom = ?, categorie = ?, prix = ?, image = ?, description = ? WHERE id = ?')->execute([$nom, $cat, $prix, $nomImage, $desc, $articleId]);
                    }
                    synchroniser_variantes($db, $articleId, $variantes);
                    $db->commit();

                    if ($action === 'modifier' && $nouvelle !== null) { supprimer_image($existant['image']); }
                    flash('ok', ta($action === 'ajouter' ? 'msg_added' : 'msg_edited'));
                    header('Location: ' . $retour);
                    exit;
                } catch (Throwable $e) {
                    if ($db->inTransaction()) { $db->rollBack(); }
                    if ($nouvelle !== null) { supprimer_image($nouvelle); }
                    error_log('CFASHOP admin catalogue : ' . $e->getMessage());
                    $cleErreur = 'msg_db_error';
                }
            }
        }
        flash('err', ta($cleErreur));            // affiché dans la page ci-dessous, avec les valeurs saisies conservées
    }
}

// ---------- Mode édition (lecture seule : lien ?action=modifier&id=...) ----------
if (!$mode_edition && ($_GET['action'] ?? '') === 'modifier' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = $db->prepare('SELECT * FROM articles WHERE id = ?');
    $st->execute([(int)($_GET['id'] ?? 0)]);
    $art_a_modifier = $st->fetch() ?: null;
    if ($art_a_modifier) {
        $mode_edition = true;
        $form = ['nom' => $art_a_modifier['nom'], 'categorie' => $art_a_modifier['categorie'], 'prix' => $art_a_modifier['prix'], 'description' => (string)$art_a_modifier['description']];
        $st = $db->prepare('SELECT taille, couleur, stock FROM article_variantes WHERE article_id = ? ORDER BY id');
        $st->execute([$art_a_modifier['id']]);
        $form_var = array_map(fn($v) => [$v['taille'], $v['couleur'], (string)$v['stock']], $st->fetchAll()) ?: [['', '', '0']];
    }
}

// ---------- Liste ----------
$sql = 'SELECT a.*, COALESCE((SELECT SUM(v.stock) FROM article_variantes v WHERE v.article_id = a.id), 0) AS stock_total FROM articles a';
if ($categorie_selectionnee !== '') {
    $st = $db->prepare($sql . ' WHERE a.categorie = ? ORDER BY a.id DESC');
    $st->execute([$categorie_selectionnee]);
} else {
    $st = $db->query($sql . ' ORDER BY a.id DESC');
}
$articles = $st->fetchAll();

$etiquettes = ['homme' => ['man', '♂'], 'femme' => ['woman', '♀'], 'enfants' => ['children', '👶'], 'accessoires' => ['accessories', '🎒']];

/** Une ligne de variante (utilisée pour les lignes existantes et pour le modèle JavaScript). */
function ligne_variante(string $t = '', string $c = '', string $s = '0'): string {
    $in = 'bg-gray-900 border border-gray-800 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-pink-500 w-full';
    return '<div class="var-row grid grid-cols-12 gap-2 items-center">'
         . '<input name="var_taille[]" maxlength="30" value="' . e($t) . '" placeholder="' . tae('var_size') . '" class="col-span-4 ' . $in . '">'
         . '<input name="var_couleur[]" maxlength="40" value="' . e($c) . '" placeholder="' . tae('var_color') . '" class="col-span-4 ' . $in . '">'
         . '<input type="number" name="var_stock[]" min="0" max="100000" step="1" value="' . e($s) . '" aria-label="' . tae('var_stock') . '" class="col-span-3 ' . $in . '">'
         . '<button type="button" class="btn-del-var col-span-1 text-red-400 hover:text-red-500" aria-label="Supprimer"><i class="fa-solid fa-xmark"></i></button>'
         . '</div>';
}

$titre_page = 'titre_catalogue';
$sous_titre = ['header_title', 'header_subtitle'];
require __DIR__ . '/admin_header.php';
?>
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
        <!-- Formulaire ajout / modification -->
        <div class="bg-gray-950 p-6 rounded-xl border border-gray-800 shadow-xl h-fit">
            <h2 class="text-xl font-bold mb-6 flex items-center gap-2 text-pink-500">
                <i class="fa-solid <?= $mode_edition ? 'fa-pen-to-square' : 'fa-plus-circle' ?>"></i> <?= $mode_edition ? tae('edit_title') : tae('add_title') ?>
            </h2>

            <form action="<?= e($retour) ?>" method="post" enctype="multipart/form-data" class="space-y-5">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $mode_edition ? 'modifier' : 'ajouter' ?>">
                <?php if ($mode_edition): ?><input type="hidden" name="id_article" value="<?= (int)$art_a_modifier['id'] ?>"><?php endif; ?>

                <div>
                    <label for="nom" class="block text-xs uppercase font-bold tracking-wider text-gray-400 mb-2"><?= tae('item_name') ?></label>
                    <input id="nom" type="text" name="nom" required maxlength="255" value="<?= e($form['nom']) ?>" class="w-full bg-gray-900 border border-gray-800 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-pink-500 transition">
                </div>

                <div>
                    <label for="categorie" class="block text-xs uppercase font-bold tracking-wider text-gray-400 mb-2"><?= tae('target_cat') ?></label>
                    <select id="categorie" name="categorie" required class="w-full bg-gray-900 border border-gray-800 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-pink-500 transition">
                        <?php foreach ($etiquettes as $valeur => [$label, $icone]): ?>
                            <option value="<?= e($valeur) ?>" <?= $form['categorie'] === $valeur ? 'selected' : '' ?>><?= tae($label) ?> <?= $icone ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="prix" class="block text-xs uppercase font-bold tracking-wider text-gray-400 mb-2"><?= tae('price') ?></label>
                    <input id="prix" type="number" name="prix" required min="1" step="1" value="<?= e($form['prix']) ?>" class="w-full bg-gray-900 border border-gray-800 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-pink-500 transition">
                </div>

                <div>
                    <label for="description" class="block text-xs uppercase font-bold tracking-wider text-gray-400 mb-2"><?= tae('description') ?> <span class="normal-case font-normal text-gray-500">- <?= tae('desc_hint') ?></span></label>
                    <textarea id="description" name="description" rows="3" maxlength="2000" class="w-full bg-gray-900 border border-gray-800 rounded-lg px-4 py-3 text-white text-sm focus:outline-none focus:border-pink-500 transition"><?= e($form['description']) ?></textarea>
                </div>

                <!-- Tailles, couleurs et stock -->
                <div class="border border-gray-800 rounded-lg p-4 bg-gray-900/40">
                    <h3 class="text-xs uppercase font-bold tracking-wider text-pink-400 mb-1"><?= tae('var_title') ?></h3>
                    <p class="text-[11px] text-gray-500 mb-3"><?= tae('var_hint') ?></p>

                    <div class="grid grid-cols-12 gap-2 text-[10px] uppercase font-bold text-gray-500 mb-1">
                        <span class="col-span-4"><?= tae('var_size') ?></span><span class="col-span-4"><?= tae('var_color') ?></span><span class="col-span-3"><?= tae('var_stock') ?></span>
                    </div>
                    <div id="variantes" class="space-y-2">
                        <?php foreach ($form_var as [$vt, $vc, $vs]) { echo ligne_variante((string)$vt, (string)$vc, (string)$vs); } ?>
                    </div>
                    <button type="button" id="btn-add-var" class="mt-3 text-xs text-gray-300 hover:text-white border border-gray-700 rounded-md px-3 py-1.5"><i class="fa-solid fa-plus mr-1"></i> <?= tae('var_add') ?></button>

                    <details class="mt-4">
                        <summary class="text-xs text-gray-400 cursor-pointer hover:text-white"><?= tae('var_gen_title') ?></summary>
                        <div class="mt-3 space-y-2">
                            <input id="gen_t" type="text" placeholder="<?= tae('var_gen_sizes') ?> : S, M, L" class="w-full bg-gray-900 border border-gray-800 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-pink-500">
                            <input id="gen_c" type="text" placeholder="<?= tae('var_gen_colors') ?> : Noir, Rouge" class="w-full bg-gray-900 border border-gray-800 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-pink-500">
                            <div class="flex gap-2">
                                <input id="gen_s" type="number" min="0" value="5" aria-label="<?= tae('var_gen_stock') ?>" class="w-24 bg-gray-900 border border-gray-800 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-pink-500">
                                <button type="button" id="btn-gen" class="flex-1 text-xs font-bold uppercase bg-gray-800 hover:bg-gray-700 text-white rounded-lg px-3 py-2"><?= tae('var_gen_btn') ?></button>
                            </div>
                        </div>
                    </details>
                </div>

                <div>
                    <label class="block text-xs uppercase font-bold tracking-wider text-gray-400 mb-2"><?= tae('photo') ?> <?= $mode_edition ? tae('photo_empty_alert') : '' ?></label>
                    <div class="border-2 border-dashed border-gray-800 hover:border-pink-500 rounded-lg p-4 text-center cursor-pointer transition relative bg-gray-900">
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" <?= $mode_edition ? '' : 'required' ?> class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                        <i class="fa-solid fa-cloud-arrow-up text-2xl text-gray-500 mb-1"></i>
                        <p class="text-xs text-gray-300"><?= tae('select_file') ?></p>
                        <p class="text-[10px] text-gray-500 mt-1"><?= tae('file_hint') ?></p>
                    </div>
                    <?php if ($mode_edition): ?>
                        <div class="mt-2 text-xs text-gray-400 flex items-center gap-2">
                            <span><?= tae('current_img') ?></span>
                            <img src="uploads/<?= e(rawurlencode($art_a_modifier['image'])) ?>" alt="" class="w-8 h-8 object-cover rounded">
                        </div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="w-full <?= $mode_edition ? 'bg-blue-600 hover:bg-blue-700' : 'bg-pink-600 hover:bg-pink-700' ?> text-white font-bold py-3 px-4 rounded-lg transition uppercase tracking-wider text-sm shadow-lg">
                    <i class="fa-solid fa-save mr-2"></i> <?= $mode_edition ? tae('btn_edit') : tae('btn_add') ?>
                </button>
                <?php if ($mode_edition): ?>
                    <a href="<?= e($retour) ?>" class="block text-center text-xs text-gray-400 hover:text-white underline mt-2"><?= tae('cancel') ?></a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Liste des articles -->
        <div class="xl:col-span-2 bg-gray-950 p-6 rounded-xl border border-gray-800 shadow-xl">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
                <h2 class="text-xl font-bold flex items-center gap-2 text-blue-400">
                    <i class="fa-solid fa-boxes-stacked"></i>
                    <?= $categorie_selectionnee !== '' ? tae('items_filtered') . e(ucfirst($categorie_selectionnee)) : tae('all_items') ?> (<?= count($articles) ?>)
                </h2>
                <?php if ($categorie_selectionnee !== ''): ?>
                    <a href="admin_catalogue.php" class="text-xs font-bold uppercase bg-gray-900 border border-gray-800 text-gray-400 hover:text-white px-3 py-1.5 rounded-lg transition flex items-center gap-1"><i class="fa-solid fa-rotate-left"></i> <?= tae('show_all') ?></a>
                <?php endif; ?>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-800 text-gray-400 text-xs uppercase tracking-wider">
                            <th class="pb-3 font-semibold"><?= tae('th_item') ?></th>
                            <th class="pb-3 font-semibold"><?= tae('th_cat') ?></th>
                            <th class="pb-3 font-semibold"><?= tae('th_price') ?></th>
                            <th class="pb-3 font-semibold"><?= tae('th_stock') ?></th>
                            <th class="pb-3 font-semibold text-center"><?= tae('th_actions') ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800/50 text-sm">
                        <?php if (!$articles): ?>
                            <tr><td colspan="5" class="py-4 text-center text-gray-500 italic"><?= tae('no_item') ?></td></tr>
                        <?php else: foreach ($articles as $art): $sk = (int)$art['stock_total']; ?>
                            <tr>
                                <td class="py-3 flex items-center gap-3">
                                    <img src="uploads/<?= e(rawurlencode($art['image'])) ?>" alt="" loading="lazy" class="w-10 h-10 object-cover rounded-lg border border-gray-800">
                                    <span class="font-medium text-gray-200"><?= e($art['nom']) ?></span>
                                </td>
                                <td class="py-3 text-gray-400 uppercase text-xs"><?= e($art['categorie']) ?></td>
                                <td class="py-3 font-bold text-pink-500 whitespace-nowrap"><?= fcfa($art['prix']) ?></td>
                                <td class="py-3 whitespace-nowrap">
                                    <?php if ($sk <= 0): ?>
                                        <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-red-950 text-red-400 border border-red-900"><?= tae('stock_out') ?></span>
                                    <?php elseif ($sk <= STOCK_BAS): ?>
                                        <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-yellow-950 text-yellow-400 border border-yellow-900"><?= $sk ?></span>
                                    <?php else: ?>
                                        <span class="text-xs font-bold text-gray-300"><?= $sk ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 text-center">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="admin_catalogue.php?action=modifier&id=<?= (int)$art['id'] ?><?= $categorie_selectionnee !== '' ? '&cat=' . e($categorie_selectionnee) : '' ?>" class="text-blue-400 hover:text-blue-500 bg-blue-950/40 border border-blue-900/50 px-2.5 py-1 rounded-md text-xs transition" aria-label="<?= tae('btn_edit') ?>"><i class="fa-solid fa-pen"></i></a>
                                        <form action="<?= e($retour) ?>" method="post" class="m-0" onsubmit="return confirm(<?= e(json_encode(ta('confirm_delete'), JSON_UNESCAPED_UNICODE)) ?>);">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="supprimer">
                                            <input type="hidden" name="id" value="<?= (int)$art['id'] ?>">
                                            <button type="submit" class="text-red-400 hover:text-red-500 bg-red-950/40 border border-red-900/50 px-2.5 py-1 rounded-md text-xs transition" aria-label="Supprimer"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <template id="tpl-var"><?= ligne_variante() ?></template>
    <script>
    (function () {
        const boite = document.getElementById('variantes'), modele = document.getElementById('tpl-var');
        const champ = (ligne, nom) => ligne.querySelector('[name="' + nom + '[]"]');
        function ajouter(t, c, s) {
            const ligne = modele.content.firstElementChild.cloneNode(true);
            champ(ligne, 'var_taille').value = t || ''; champ(ligne, 'var_couleur').value = c || ''; champ(ligne, 'var_stock').value = s === undefined ? '0' : s;
            boite.appendChild(ligne);
        }
        document.getElementById('btn-add-var').addEventListener('click', () => ajouter());
        boite.addEventListener('click', e => {
            const b = e.target.closest('.btn-del-var');
            if (b) { b.closest('.var-row').remove(); }
        });
        document.getElementById('btn-gen').addEventListener('click', () => {
            const liste = id => document.getElementById(id).value.split(',').map(x => x.trim()).filter(Boolean);
            const T = liste('gen_t'), C = liste('gen_c'), stock = document.getElementById('gen_s').value || '0';
            const tt = T.length ? T : [''], cc = C.length ? C : [''];
            boite.querySelectorAll('.var-row').forEach(l => { if (!champ(l, 'var_taille').value && !champ(l, 'var_couleur').value) l.remove(); });   // retire les lignes vides
            const existants = new Set([...boite.querySelectorAll('.var-row')].map(l => (champ(l, 'var_taille').value + '|' + champ(l, 'var_couleur').value).toLowerCase()));
            tt.forEach(t => cc.forEach(c => { if (!existants.has((t + '|' + c).toLowerCase())) ajouter(t, c, stock); }));
        });
    })();
    </script>
<?php require __DIR__ . '/admin_footer.php';
