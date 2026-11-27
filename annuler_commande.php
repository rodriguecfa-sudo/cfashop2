<?php
require_once __DIR__ . '/config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);

    try {
        $db->beginTransaction();
        // La commande doit appartenir au client connecté ET être encore « En attente »
        $st = $db->prepare('UPDATE commandes SET statut = "Annulée" WHERE id = ? AND client_id = ? AND statut = "En attente"');
        $st->execute([$id, $_SESSION['client_id']]);
        if ($st->rowCount() === 1) {
            restocker_commande($db, $id);            // les articles reviennent en stock
            $db->commit();
            flash('ok', tr('flash_annulee'));
        } else {
            $db->rollBack();
            flash('err', tr('flash_non_annulable'));
        }
    } catch (Throwable $e) {
        if ($db->inTransaction()) { $db->rollBack(); }
        error_log('CFASHOP annulation : ' . $e->getMessage());
        flash('err', tr('flash_non_annulable'));
    }
}
header('Location: mes_commandes.php');
exit;
