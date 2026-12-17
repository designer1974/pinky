<?php
/* Retour des prestataires de paiement (Stripe Checkout, PayPal) */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/payments.php';
start_session();
$m = (string)($_GET['m'] ?? ''); $id = (string)($_GET['o'] ?? '');
$order = null; foreach (db_read('orders') as $o) if ($o['id'] === $id) $order = $o;
if (!$order) { header('Location: ./'); exit; }
$back = 'merci.php?o=' . rawurlencode($order['id']) . '&k=' . $order['key'];
if ($order['status'] !== 'pending') { header("Location: $back"); exit; }
$ok = false;
if ($m === 'stripe' && !empty($_GET['sid']) && ($order['pay_ref'] ?? '') === $_GET['sid']) $ok = stripe_verify((string)$_GET['sid']);
if ($m === 'paypal' && !empty($_GET['token']) && ($order['pay_ref'] ?? '') === $_GET['token']) $ok = paypal_capture((string)$_GET['token']);
if ($ok) set_order_status($order['id'], 'paid', 'Paiement accepté — ' . (settings()['payments'][$order['payment']]['name'] ?? ''));
header('Location: ' . $back . ($ok ? '' : '&echec=1'));
