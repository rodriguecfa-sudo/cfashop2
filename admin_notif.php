<?php
/** Point d'accès JSON : nombre de commandes en attente et numéro de la dernière commande (réservé à l'admin connecté). */
require_once __DIR__ . '/admin_config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!admin_connecte()) { http_response_code(401); echo '{"erreur":"non connecté"}'; exit; }

$attente = (int)$db->query("SELECT COUNT(*) FROM commandes WHERE statut = 'En attente'")->fetchColumn();
$dernier = (int)$db->query('SELECT COALESCE(MAX(id), 0) FROM commandes')->fetchColumn();
echo json_encode(['attente' => $attente, 'dernier_id' => $dernier]);
