<?php
/* Notification serveur du CMI après paiement (vérifie la signature) */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/payments.php';
header('Content-Type: text/plain; charset=utf-8');
$p = $_POST;
$key = settings()['payments']['cmi']['store_key'] ?? '';
if (!$key || empty($p['oid']) || empty($p['HASH'] ?? $p['hash'] ?? '')) { echo 'FAILURE'; exit; }
$given = $p['HASH'] ?? $p['hash'];
if (!hash_equals(cmi_hash($p, $key), (string)$given)) { log_error('CMI : signature invalide pour ' . $p['oid']); echo 'FAILURE'; exit; }
$order = null; foreach (db_read('orders') as $o) if ($o['id'] === $p['oid']) $order = $o;
if (!$order) { echo 'FAILURE'; exit; }
if (($p['ProcReturnCode'] ?? '') === '00') {
    if ($order['status'] === 'pending') set_order_status($order['id'], 'paid', 'Paiement accepté — carte bancaire (CMI)', ['pay_ref' => (string)($p['TransId'] ?? '')]);
    echo 'ACTION=POSTAUTH';
} else {
    echo 'APPROVED'; // refus enregistré côté CMI, rien à faire ici
}
