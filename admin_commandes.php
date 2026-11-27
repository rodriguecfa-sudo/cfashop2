<?php
require_once __DIR__ . '/admin_config.php';
admin_require();

$cle_statut    = $_GET['statut'] ?? '';
$statut_filtre = isset(STATUTS_FILTRE[$cle_statut]) ? $cle_statut : '';
$retour        = 'admin_commandes.php' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');

// Transitions autorisées : on ne peut jamais « ressusciter » ni modifier une commande déjà livrée ou annulée
$transitions = [
    'confirmer' => ['vers' => 'Confirmée', 'depuis' => ['En attente'],              'msg' => 'msg_confirm_success'],
    'livrer'    => ['vers' => 'Livrée',    'depuis' => ['En attente', 'Confirmée'], 'msg' => 'msg_delivery_success'],
    'annuler'   => ['vers' => 'Annulée',   'depuis' => ['En attente', 'Confirmée'], 'msg' => 'msg_cancel_success'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    if (isset($transitions[$action])) {
        $t  = $transitions[$action];
        $in = implode(',', array_fill(0, count($t['depuis']), '?'));
        $db->beginTransaction();
        $st = $db->prepare("UPDATE commandes SET statut = ? WHERE id = ? AND statut IN ($in)");
        $st->execute(array_merge([$t['vers'], $id], $t['depuis']));
        if ($st->rowCount() === 1) {
            if ($action === 'annuler') { restocker_commande($db, $id); }     // les articles reviennent en stock
            $db->commit();
            flash('ok', ta($t['msg'], $id));
        } else {
            $db->rollBack();
            flash('err', ta('msg_not_changed'));
        }
    }
    header('Location: ' . $retour);
    exit;
}

// Liste paginée (+ filtre par statut)
$where  = $statut_filtre !== '' ? 'WHERE statut = :s' : '';
$st = $db->prepare("SELECT COUNT(*) FROM commandes $where");
if ($statut_filtre !== '') { $st->bindValue(':s', STATUTS_FILTRE[$statut_filtre]); }
$st->execute();
$total_cmd = (int)$st->fetchColumn();

$par_page  = 10;
$nb_pages  = max(1, (int)ceil($total_cmd / $par_page));
$page      = min(max(1, (int)($_GET['page'] ?? 1)), $nb_pages);

$st = $db->prepare("SELECT * FROM commandes $where ORDER BY id DESC LIMIT :l OFFSET :o");
if ($statut_filtre !== '') { $st->bindValue(':s', STATUTS_FILTRE[$statut_filtre]); }
$st->bindValue(':l', $par_page, PDO::PARAM_INT);
$st->bindValue(':o', ($page - 1) * $par_page, PDO::PARAM_INT);
$st->execute();
$commandes = $st->fetchAll();

$stats = stats_par_jour($db, 7);

$badges = [   // statut en base => [clé de langue, classes]
    'En attente' => ['st_pending',   'bg-yellow-950 text-yellow-400 border-yellow-900'],
    'Confirmée'  => ['st_confirmed', 'bg-blue-950 text-blue-400 border-blue-900'],
    'Livrée'     => ['st_delivered', 'bg-green-950 text-green-400 border-green-900'],
    'Annulée'    => ['st_cancelled', 'bg-red-950 text-red-400 border-red-900'],
];

/** Petit formulaire d'action (POST + CSRF + confirmation). */
function bouton_commande(string $action, int $id, string $labelCle, string $confirmCle, string $classes): string {
    return '<form action="" method="post" class="m-0" onsubmit="return confirm(' . e(json_encode(ta($confirmCle), JSON_UNESCAPED_UNICODE)) . ');">'
         . csrf_field() . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="id" value="' . $id . '">'
         . '<button type="submit" class="inline-flex items-center justify-center text-xs font-semibold px-2.5 py-1.5 rounded border transition ' . $classes . '">' . tae($labelCle) . '</button></form>';
}

$titre_page = 'titre_commandes';
$sous_titre = ['orders_received', 'orders_sub'];
require __DIR__ . '/admin_header.php';

require __DIR__ . '/admin_graphes.php';
?>
    <section class="bg-gray-950 p-6 rounded-xl border border-gray-800 shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-800 text-gray-400 text-xs uppercase tracking-wider">
                        <th class="pb-3 font-semibold"># ID</th>
                        <th class="pb-3 font-semibold"><?= tae('th_client') ?></th>
                        <th class="pb-3 font-semibold"><?= tae('th_contact') ?></th>
                        <th class="pb-3 font-semibold"><?= tae('th_ordered') ?></th>
                        <th class="pb-3 font-semibold"><?= tae('th_total') ?></th>
                        <th class="pb-3 font-semibold"><?= tae('th_date') ?></th>
                        <th class="pb-3 font-semibold"><?= tae('th_status') ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800/50 text-sm">
                    <?php if (!$commandes): ?>
                        <tr><td colspan="7" class="py-4 text-center text-gray-500 italic"><?= tae('no_order') ?></td></tr>
                    <?php else: foreach ($commandes as $c): ?>
                        <?php [$cleBadge, $classesBadge] = $badges[$c['statut']] ?? $badges['En attente']; $id = (int)$c['id']; ?>
                        <tr>
                            <td class="py-4 text-gray-400 font-mono">#<?= $id ?></td>
                            <td class="py-4 font-semibold text-gray-200"><?= e($c['nom_client']) ?></td>
                            <td class="py-4 text-xs text-gray-400">
                                <a href="https://wa.me/237<?= e(preg_replace('/\D+/', '', $c['telephone'])) ?>" target="_blank" rel="noopener" class="hover:text-green-400"><i class="fa-brands fa-whatsapp mr-1"></i><?= e($c['telephone']) ?></a><br>
                                <span class="text-gray-500"><?= e($c['ville']) ?></span>
                            </td>
                            <td class="py-4 text-gray-300 text-xs max-w-xs truncate" title="<?= e($c['articles']) ?>"><?= e($c['articles']) ?></td>
                            <td class="py-4 font-bold text-emerald-400 whitespace-nowrap"><?= fcfa($c['total']) ?></td>
                            <td class="py-4 text-xs text-gray-500 whitespace-nowrap"><?= e(date('d/m/Y H:i', strtotime($c['date_commande']))) ?></td>
                            <td class="py-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="border text-xs px-2.5 py-1 rounded-full font-medium <?= $classesBadge ?>"><?= tae($cleBadge) ?></span>
                                    <?php if ($c['statut'] === 'En attente'): ?>
                                        <?= bouton_commande('confirmer', $id, 'btn_confirm', 'confirm_confirm', 'bg-blue-950/60 hover:bg-blue-900 border-blue-800/60 text-blue-400') ?>
                                    <?php endif; ?>
                                    <?php if (in_array($c['statut'], ['En attente', 'Confirmée'], true)): ?>
                                        <?= bouton_commande('livrer', $id, 'btn_deliver', 'confirm_delivery', 'bg-green-950/60 hover:bg-green-900 border-green-800/60 text-green-400') ?>
                                        <?= bouton_commande('annuler', $id, 'btn_cancel', 'confirm_cancel', 'bg-red-950/40 hover:bg-red-900/60 border-red-900/60 text-red-400') ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($nb_pages > 1): ?>
            <div class="flex justify-between items-center pt-6 border-t border-gray-800 text-xs mt-4">
                <span class="text-gray-400"><?= ta('page_of', $page, $nb_pages) ?></span>
                <div class="inline-flex gap-1">
                    <a href="admin_commandes.php?<?= e(http_build_query(array_merge($_GET, ['page' => $page - 1]))) ?>" class="px-3 py-1.5 rounded bg-gray-900 text-gray-400 border border-gray-800 hover:text-white transition <?= $page <= 1 ? 'pointer-events-none opacity-40' : '' ?>"><?= tae('prev') ?></a>
                    <a href="admin_commandes.php?<?= e(http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>" class="px-3 py-1.5 rounded bg-gray-900 text-gray-400 border border-gray-800 hover:text-white transition <?= $page >= $nb_pages ? 'pointer-events-none opacity-40' : '' ?>"><?= tae('next') ?></a>
                </div>
            </div>
        <?php endif; ?>
    </section>
<?php require __DIR__ . '/admin_footer.php';
