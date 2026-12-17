<?php
/* Pinky store — API JSON (boutique, compte client, administration) */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/payments.php';
security_headers();
start_session();

$a = (string)($_GET['a'] ?? '');
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST') check_csrf();

function need_admin(): array { $u = current_admin(); if (!$u) json_out(['error' => 'Connexion administrateur requise.'], 401); return $u; }
function no_demo(array $a): void { if (!empty($a['demo'])) json_out(['error' => 'Action désactivée dans le compte de démonstration.'], 403); }
function need_customer(): array { $u = current_customer(); if (!$u) json_out(['error' => 'Veuillez vous connecter.'], 401); return $u; }
function str($v, int $max = 500): string { return mb_substr(trim((string)$v), 0, $max); }
function customer_public(array $c): array { unset($c['pass']); return $c; }

switch ($a) {

/* =================== BOUTIQUE =================== */
case 'quote':
    $b = body();
    json_out(price_cart((array)($b['items'] ?? []), str($b['carrier'] ?? ''), str($b['coupon'] ?? '', 40), str($b['payment'] ?? ''), str($b['country'] ?? 'France', 60), str($b['currency'] ?? 'EUR', 3)));

case 'checkout':
    $b = body();
    $q = price_cart((array)($b['items'] ?? []), str($b['carrier'] ?? ''), str($b['coupon'] ?? '', 40), str($b['payment'] ?? ''), str($b['address']['country'] ?? 'France', 60), str($b['currency'] ?? 'EUR', 3));
    if (!$q['items']) json_out(['error' => 'Votre panier est vide.'], 422);
    if ($q['errors']) json_out(['error' => implode(' ', $q['errors'])], 422);
    $pay = str($b['payment'] ?? '');
    $enabled = array_column(public_payments(), 'id');
    if (!in_array($pay, $enabled, true)) json_out(['error' => 'Choisissez un moyen de paiement.'], 422);
    $ad = (array)($b['address'] ?? []);
    $email = filter_var(str($b['email'] ?? '', 120), FILTER_VALIDATE_EMAIL);
    $first = str($b['first'] ?? '', 60); $last = str($b['last'] ?? '', 60);
    $addr = ['street' => str($ad['street'] ?? '', 160), 'zip' => str($ad['zip'] ?? '', 12), 'city' => str($ad['city'] ?? '', 80), 'country' => str($ad['country'] ?? 'France', 60)];
    $phone = str($b['phone'] ?? '', 30);
    if (!$email || !$first || !$last || !$addr['street'] || !$addr['zip'] || !$addr['city']) json_out(['error' => 'Merci de compléter vos coordonnées de livraison.'], 422);
    if (strlen(preg_replace('/\D/', '', $phone)) < 8) json_out(['error' => 'Indiquez un numéro de téléphone valide : le livreur vous appellera.'], 422);
    if ($pay === 'cod') {
        $cod = settings()['payments']['cod'];
        if (!empty($cod['countries']) && !in_array($addr['country'], $cod['countries'], true)) json_out(['error' => 'Le paiement à la livraison n\'est pas disponible pour ce pays.'], 422);
        if (!empty($cod['max']) && $q['total'] / max(0.0001, $q['rate']) > (float)$cod['max']) json_out(['error' => 'Le paiement à la livraison est limité à ' . money((float)$cod['max']) . '.'], 422);
    }
    $cust = current_customer();
    // Création de compte facultative au moment de la commande
    if (!$cust && !empty($b['create_account'])) {
        $pw = (string)($b['password'] ?? '');
        if (strlen($pw) < 8) json_out(['error' => 'Le mot de passe doit contenir au moins 8 caractères.'], 422);
        $exists = array_filter(db_read('customers'), fn($c) => strcasecmp($c['email'], $email) === 0);
        if ($exists) json_out(['error' => 'Un compte existe déjà avec cet e-mail : connectez-vous.'], 422);
        $cust = ['id' => new_id('c'), 'first' => $first, 'last' => $last, 'email' => $email, 'pass' => password_hash($pw, PASSWORD_DEFAULT), 'phone' => str($b['phone'] ?? '', 30), 'address' => $addr, 'created' => now(), 'newsletter' => !empty($b['newsletter'])];
        db_update('customers', function (&$l) use ($cust) { $l[] = $cust; });
        session_regenerate_id(true); $_SESSION['customer'] = $cust['id'];
    }
    $order = db_update('orders', function (&$orders) use ($q, $pay, $email, $first, $last, $addr, $b, $cust) {
        $max = 10230; foreach ($orders as $o) $max = max($max, (int)substr($o['id'], 3));
        $o = ['id' => 'PK-' . ($max + 1), 'customer' => $cust['id'] ?? null, 'email' => $email, 'name' => "$first $last", 'phone' => str($b['phone'] ?? '', 30), 'tracking_events' => [], 'cod_paid' => false,
            'address' => $addr, 'items' => $q['items'], 'subtotal' => $q['subtotal'], 'discount' => $q['discount'], 'coupon' => $q['coupon'],
            'shipping' => $q['shipping'], 'fee' => $q['fee'], 'carrier' => $q['carrier'], 'total' => $q['total'], 'payment' => $pay, 'status' => 'pending',
            'currency' => $q['currency'], 'rate' => $q['rate'], 'tax' => $q['tax'], 'tax_rate' => $q['tax_rate'], 'tax_included' => $q['tax_included'],
            'tracking' => '', 'history' => [['status' => 'pending', 'at' => now(), 'note' => 'Commande passée sur le site']], 'created' => now(), 'note' => '',
            'key' => bin2hex(random_bytes(10))];
        array_unshift($orders, $o);
        return $o;
    });
    if ($q['coupon']) db_update('settings', function (&$s) use ($q) {
        $s['coupons'] = $s['coupons'] ?? settings()['coupons'];
        foreach ($s['coupons'] as &$c) if ($c['code'] === $q['coupon']) $c['uses'] = ($c['uses'] ?? 0) + 1;
    });
    $_SESSION['last_order'] = $order['id'];
    $done = base_url() . '/merci.php?o=' . rawurlencode($order['id']) . '&k=' . $order['key'];
    if (in_array($pay, ['card', 'wallets', 'paypal', 'cmi'], true)) {
        if (payment_is_live($pay)) {
            if ($pay === 'cmi') { $r = cmi_start($order); set_order_status($order['id'], 'pending', '', ['pay_ref' => $order['id']]); json_out(['post' => $r['post']]); }
            $r = $pay === 'paypal' ? paypal_start($order) : stripe_start($order);
            if (!empty($r['error'])) json_out(['error' => $r['error']], 502);
            set_order_status($order['id'], 'pending', '', ['pay_ref' => $r['ref']]);
            json_out(['redirect' => $r['redirect']]);
        }
        json_out(['demo' => true, 'order' => $order['id'], 'total' => $order['total'], 'currency' => $order['currency'], 'method' => $pay, 'done' => $done]);
    }
    if ($pay === 'cod') set_order_status($order['id'], 'preparing', 'Paiement à la livraison : commande confirmée, à régler au livreur');
    json_out(['redirect' => $done]);

case 'demo_pay': // paiement simulé (mode démo, aucune clé configurée)
    $b = body();
    $id = str($b['order'] ?? '', 20);
    if (($_SESSION['last_order'] ?? '') !== $id) json_out(['error' => 'Commande introuvable.'], 404);
    $ok = !empty($b['ok']);
    $o = null; foreach (db_read('orders') as $x) if ($x['id'] === $id) $o = $x;
    if (!$o || $o['status'] !== 'pending' || payment_is_live($o['payment'])) json_out(['error' => 'Paiement déjà traité.'], 409);
    if ($ok) set_order_status($id, 'paid', 'Paiement accepté (démo) — ' . (settings()['payments'][$o['payment']]['name'] ?? ''));
    json_out(['ok' => $ok, 'redirect' => base_url() . '/merci.php?o=' . rawurlencode($id) . '&k=' . $o['key'] . ($ok ? '' : '&echec=1')]);

case 'track': // suivi sans compte : n° de commande + e-mail
    $b = body();
    if (too_many('track', 20)) json_out(['error' => 'Trop de tentatives, réessayez plus tard.'], 429);
    hit('track');
    $id = strtoupper(str($b['order'] ?? '', 20)); $mail = str($b['email'] ?? '', 120);
    foreach (db_read('orders') as $o) if ($o['id'] === $id && strcasecmp($o['email'], $mail) === 0) json_out(['order' => order_public($o)]);
    json_out(['error' => 'Aucune commande ne correspond à ce numéro et à cet e-mail.'], 404);

case 'newsletter':
    $mail = filter_var(str(body()['email'] ?? '', 120), FILTER_VALIDATE_EMAIL);
    if (!$mail) json_out(['error' => 'Adresse e-mail invalide.'], 422);
    db_update('newsletter', function (&$l) use ($mail) {
        foreach ($l as $x) if (strcasecmp($x['email'], $mail) === 0) return;
        $l[] = ['email' => $mail, 'at' => now()];
    });
    json_out(['ok' => true]);

/* =================== COMPTE CLIENT =================== */
case 'login':
    $b = body();
    $role = $b['role'] ?? 'customer';
    $mail = str($b['email'] ?? '', 120); $pw = (string)($b['password'] ?? '');
    if (too_many('login')) json_out(['error' => 'Trop de tentatives. Réessayez dans 15 minutes.'], 429);
    $list = db_read($role === 'admin' ? 'admins' : 'customers');
    foreach ($list as $u) {
        if (strcasecmp($u['email'], $mail) === 0 && password_verify($pw, $u['pass'])) {
            session_regenerate_id(true);
            if ($role === 'admin') $_SESSION['admin'] = $u['id']; else $_SESSION['customer'] = $u['id'];
            json_out(['ok' => true, 'redirect' => $role === 'admin' ? 'admin.php' : 'compte.php']);
        }
    }
    hit('login');
    json_out(['error' => 'E-mail ou mot de passe incorrect.'], 401);

case 'demo_login': // accès démo en un clic, sans afficher d'identifiants
    $role = (body()['role'] ?? '') === 'admin' ? 'admin' : 'customer';
    $list = db_read($role === 'admin' ? 'admins' : 'customers');
    $u = null;
    foreach ($list as $x) if ($role === 'admin' ? !empty($x['demo']) : strcasecmp($x['email'], 'client@demo.fr') === 0) $u = $x;
    if (!$u) json_out(['error' => "L'accès démo n'est pas disponible."], 404);
    session_regenerate_id(true);
    if ($role === 'admin') $_SESSION['admin'] = $u['id']; else $_SESSION['customer'] = $u['id'];
    json_out(['ok' => true, 'redirect' => $role === 'admin' ? 'admin.php' : 'compte.php']);

case 'register':
    $b = body();
    $mail = filter_var(str($b['email'] ?? '', 120), FILTER_VALIDATE_EMAIL);
    $pw = (string)($b['password'] ?? '');
    $first = str($b['first'] ?? '', 60); $last = str($b['last'] ?? '', 60);
    if (!$mail || !$first || !$last) json_out(['error' => 'Merci de remplir tous les champs.'], 422);
    if (strlen($pw) < 8) json_out(['error' => 'Le mot de passe doit contenir au moins 8 caractères.'], 422);
    if (too_many('register', 10)) json_out(['error' => 'Trop de tentatives.'], 429);
    hit('register');
    $c = db_update('customers', function (&$l) use ($mail, $pw, $first, $last, $b) {
        foreach ($l as $x) if (strcasecmp($x['email'], $mail) === 0) return null;
        $c = ['id' => new_id('c'), 'first' => $first, 'last' => $last, 'email' => $mail, 'pass' => password_hash($pw, PASSWORD_DEFAULT), 'phone' => '', 'address' => ['street' => '', 'zip' => '', 'city' => '', 'country' => 'France'], 'created' => now(), 'newsletter' => !empty($b['newsletter'])];
        $l[] = $c; return $c;
    });
    if (!$c) json_out(['error' => 'Un compte existe déjà avec cet e-mail.'], 422);
    session_regenerate_id(true); $_SESSION['customer'] = $c['id'];
    json_out(['ok' => true, 'redirect' => 'compte.php']);

case 'logout':
    $_SESSION = []; session_destroy();
    json_out(['ok' => true]);

case 'me':
    $c = need_customer();
    $orders = array_values(array_map('order_public', array_filter(db_read('orders'), fn($o) => $o['customer'] === $c['id'] || strcasecmp($o['email'], $c['email']) === 0)));
    json_out(['customer' => customer_public($c), 'orders' => $orders]);

case 'me_save':
    $c = need_customer(); $b = body();
    $res = db_update('customers', function (&$l) use ($c, $b) {
        foreach ($l as &$x) if ($x['id'] === $c['id']) {
            if (isset($b['first'])) $x['first'] = str($b['first'], 60);
            if (isset($b['last'])) $x['last'] = str($b['last'], 60);
            if (isset($b['phone'])) $x['phone'] = str($b['phone'], 30);
            if (isset($b['address'])) foreach (['street', 'zip', 'city', 'country'] as $k) $x['address'][$k] = str($b['address'][$k] ?? '', 160);
            if (isset($b['newsletter'])) $x['newsletter'] = (bool)$b['newsletter'];
            if (!empty($b['new_password'])) {
                if (!password_verify((string)($b['old_password'] ?? ''), $x['pass'])) return 'Mot de passe actuel incorrect.';
                if (strlen($b['new_password']) < 8) return 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
                $x['pass'] = password_hash($b['new_password'], PASSWORD_DEFAULT);
            }
            return true;
        }
        return 'Compte introuvable.';
    });
    if ($res !== true) json_out(['error' => $res], 422);
    json_out(['ok' => true]);

/* =================== ADMINISTRATION =================== */
case 'admin_setup': // création du premier administrateur avec le lien d'activation
    $b = body();
    $acc = db_read('access');
    $tok = (string)($b['token'] ?? '');
    if (empty($acc['activate']) || !hash_equals($acc['activate'], hash('sha256', $tok))) json_out(['error' => "Lien d'activation invalide ou déjà utilisé."], 403);
    $mail = filter_var(str($b['email'] ?? '', 120), FILTER_VALIDATE_EMAIL); $pw = (string)($b['password'] ?? '');
    if (!$mail || strlen($pw) < 10) json_out(['error' => 'E-mail valide et mot de passe de 10 caractères minimum.'], 422);
    $u = ['id' => new_id('a'), 'name' => str($b['name'] ?? 'Administrateur', 60), 'email' => $mail, 'pass' => password_hash($pw, PASSWORD_DEFAULT), 'created' => now()];
    db_update('admins', function (&$l) use ($u) { $l[] = $u; });
    db_write('access', ['activate' => '']);
    session_regenerate_id(true); $_SESSION['admin'] = $u['id'];
    json_out(['ok' => true, 'redirect' => 'admin.php']);

case 'orders_poll':
    need_admin();
    $ids = array_slice(array_column(db_read('orders'), 'id'), 0, 20);
    json_out(['latest' => $ids[0] ?? null, 'ids' => $ids]);

case 'admin_data':
    need_admin();
    $s = settings();
    $pay = $s['payments'];
    foreach (['secret_key' => 'card', 'secret' => 'paypal', 'store_key' => 'cmi'] as $k => $m) { $pay[$m][$k . '_set'] = ($pay[$m][$k] ?? '') !== ''; $pay[$m][$k] = ''; }
    json_out([
        'orders' => db_read('orders'), 'products' => db_read('products'), 'categories' => db_read('categories', default_categories()),
        'customers' => array_map('customer_public', db_read('customers')), 'newsletter' => db_read('newsletter'),
        'settings' => array_merge($s, ['payments' => $pay]), 'templates' => TEMPLATES, 'presets' => TEMPLATE_PRESETS, 'fonts' => array_map(fn($f) => $f[0], THEME_FONTS), 'theme_css' => theme_css(), 'statuses' => ORDER_STATUSES,
        'admins' => array_map(fn($x) => ['id' => $x['id'], 'name' => $x['name'], 'email' => $x['email'], 'created' => $x['created'], 'demo' => !empty($x['demo'])], db_read('admins')),
        'me' => current_admin()['id'], 'is_demo' => !empty(current_admin()['demo']), 'base' => base_url(),
    ]);

case 'order_update':
    need_admin(); $b = body();
    $id = str($b['id'] ?? '', 20); $st = str($b['status'] ?? '', 20);
    if ($st && !isset(ORDER_STATUSES[$st])) json_out(['error' => 'Statut inconnu.'], 422);
    $extra = [];
    if (isset($b['tracking'])) $extra['tracking'] = str($b['tracking'], 60);
    if (isset($b['carrier'])) $extra['carrier'] = str($b['carrier'], 30);
    if (isset($b['note'])) $extra['note'] = str($b['note'], 1000);
    $cur = null; foreach (db_read('orders') as $o) if ($o['id'] === $id) $cur = $o;
    if (!$cur) json_out(['error' => 'Commande introuvable.'], 404);
    $o = set_order_status($id, $st ?: $cur['status'], str($b['message'] ?? '', 200), $extra);
    json_out(['ok' => true, 'order' => $o]);

case 'track_add': // ajoute une étape du colis (ville, texte, date)
    need_admin(); $b = body();
    $id = str($b['id'] ?? '', 20); $city = str($b['city'] ?? '', 80); $text = str($b['text'] ?? '', 160);
    if (!$city || !$text) json_out(['error' => 'Indiquez la ville et l\'étape.'], 422);
    $at = strtotime((string)($b['at'] ?? '')) ?: time();
    $o = db_update('orders', function (&$orders) use ($id, $city, $text, $at, $b) {
        foreach ($orders as &$o) if ($o['id'] === $id) {
            $o['tracking_events'] = $o['tracking_events'] ?? [];
            $o['tracking_events'][] = ['at' => date('c', $at), 'city' => $city, 'text' => $text];
            usort($o['tracking_events'], fn($x, $y) => strcmp($x['at'], $y['at']));
            $st = str($b['status'] ?? '', 20);
            if ($st && isset(ORDER_STATUSES[$st]) && $st !== $o['status']) { $o['status'] = $st; $o['history'][] = ['status' => $st, 'at' => date('c', $at), 'note' => "$text — $city"]; }
            return $o;
        }
        return null;
    });
    if (!$o) json_out(['error' => 'Commande introuvable.'], 404);
    json_out(['ok' => true, 'order' => $o]);

case 'track_del':
    need_admin(); $b = body();
    $o = db_update('orders', function (&$orders) use ($b) {
        foreach ($orders as &$o) if ($o['id'] === ($b['id'] ?? '')) { array_splice($o['tracking_events'], (int)($b['i'] ?? -1), 1); return $o; }
        return null;
    });
    json_out(['ok' => (bool)$o, 'order' => $o]);

case 'cod_collect': // paiement à la livraison encaissé
    need_admin(); $id = str(body()['id'] ?? '', 20);
    $o = db_update('orders', function (&$orders) use ($id) {
        foreach ($orders as &$o) if ($o['id'] === $id && $o['payment'] === 'cod') {
            $o['cod_paid'] = true;
            $o['history'][] = ['status' => $o['status'] === 'shipped' ? 'delivered' : $o['status'], 'at' => now(), 'note' => 'Paiement encaissé à la livraison'];
            if ($o['status'] === 'shipped') $o['status'] = 'delivered';
            return $o;
        }
        return null;
    });
    if (!$o) json_out(['error' => 'Commande introuvable.'], 404);
    json_out(['ok' => true, 'order' => $o]);

case 'theme_preview':
    need_admin(); $b = body();
    $t = theme_clean((array)($b['value'] ?? []));
    json_out(['css' => theme_css($t), 'fonts' => $t['on'] && $t['font'] !== 'auto' ? THEME_FONTS[$t['font']][3] : [], 'mobile' => $t['mobile']]);

case 'test_product':
    need_admin();
    $p = ensure_test_product();
    json_out(['ok' => true, 'product' => $p, 'url' => base_url() . '/?p=' . $p['id']]);

case 'product_save':
    need_admin(); $b = (array)(body()['product'] ?? []);
    $clean = [
        'brand' => str($b['brand'] ?? '', 60), 'name' => str($b['name'] ?? '', 120), 'cat' => str($b['cat'] ?? '', 40),
        'price' => round((float)($b['price'] ?? 0), 2), 'old' => ($b['old'] ?? '') === '' || $b['old'] === null ? null : round((float)$b['old'], 2),
        'isNew' => !empty($b['isNew']), 'on' => !empty($b['on']), 'virtual' => !empty($b['virtual']), 'hidden' => !empty($b['hidden']), 'stock' => max(0, (int)($b['stock'] ?? 0)), 'sku' => str($b['sku'] ?? '', 30),
        'desc' => str($b['desc'] ?? '', 2000), 'comp' => array_values(array_filter(array_map(fn($x) => str($x, 200), (array)($b['comp'] ?? [])))),
        'sizes' => array_values(array_filter(array_map(fn($x) => str($x, 12), (array)($b['sizes'] ?? [])))),
        'out' => array_values(array_map(fn($x) => str($x, 12), (array)($b['out'] ?? []))),
        'colors' => array_values(array_filter(array_map(fn($c) => [str($c[0] ?? '', 40), preg_match('/^#[0-9a-f]{3,8}$/i', $c[1] ?? '') ? $c[1] : '#cccccc'], (array)($b['colors'] ?? [])), fn($c) => $c[0] !== '')),
        'photos' => array_values(array_slice(array_filter((array)($b['photos'] ?? []), fn($p) => is_string($p) && preg_match('#^(assets/img/p|uploads)/[\w.-]+\.(webp|jpe?g|png)$#', $p)), 0, 6)),
    ];
    if (!$clean['name'] || $clean['price'] <= 0) json_out(['error' => 'Nom et prix obligatoires.'], 422);
    if (!$clean['sizes']) $clean['sizes'] = ['Unique'];
    if (!$clean['colors']) $clean['colors'] = [['Unique', '#cccccc']];
    if (!$clean['photos']) json_out(['error' => 'Ajoutez au moins une photo.'], 422);
    $saved = db_update('products', function (&$ps) use ($b, $clean) {
        $id = (int)($b['id'] ?? 0);
        foreach ($ps as &$p) if ($p['id'] === $id) { $p = array_merge($p, $clean); return $p; }
        $max = 0; foreach ($ps as $p) $max = max($max, $p['id']);
        $n = array_merge($clean, ['id' => $max + 1, 'pop' => 0, 'created' => now()]);
        if (!$n['sku']) $n['sku'] = 'PK-' . str_pad((string)$n['id'], 4, '0', STR_PAD_LEFT);
        $ps[] = $n; return $n;
    });
    json_out(['ok' => true, 'product' => $saved]);

case 'product_quick': // interrupteur en ligne / stock / prix depuis la liste
    need_admin(); $b = body();
    $p = db_update('products', function (&$ps) use ($b) {
        foreach ($ps as &$p) if ($p['id'] === (int)$b['id']) {
            if (isset($b['on'])) $p['on'] = (bool)$b['on'];
            if (isset($b['stock'])) $p['stock'] = max(0, (int)$b['stock']);
            if (isset($b['price'])) $p['price'] = max(0.01, round((float)$b['price'], 2));
            return $p;
        }
    });
    json_out(['ok' => (bool)$p, 'product' => $p]);

case 'product_delete':
    need_admin(); $id = (int)(body()['id'] ?? 0);
    db_update('products', function (&$ps) use ($id) { $ps = array_values(array_filter($ps, fn($p) => $p['id'] !== $id)); });
    json_out(['ok' => true]);

case 'upload': // photo produit / logo → WebP redimensionné
    need_admin();
    $f = $_FILES['file'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 12 * 1024 * 1024) json_out(['error' => 'Fichier trop lourd ou invalide (max 12 Mo).'], 422);
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) json_out(['error' => 'Formats acceptés : JPG, PNG, WebP.'], 422);
    $kind = ($_POST['kind'] ?? '') === 'logo' ? 'logo' : (str_starts_with((string)($_POST['kind'] ?? ''), 'slide') ? 'slide' : 'product');
    $dir = ROOT . '/uploads';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = ($kind === 'logo' ? 'logo-' : 'p-') . bin2hex(random_bytes(6));
    $src = $info[2] === IMAGETYPE_PNG ? imagecreatefrompng($f['tmp_name']) : ($info[2] === IMAGETYPE_WEBP ? imagecreatefromwebp($f['tmp_name']) : imagecreatefromjpeg($f['tmp_name']));
    if (!$src) json_out(['error' => 'Image illisible.'], 422);
    [$w, $h] = [$info[0], $info[1]];
    if ($kind === 'product') { // recadrage 3:4, 900 × 1200
        $tw = 900; $th = 1200; $r = max($tw / $w, $th / $h);
        $cw = (int)round($tw / $r); $ch = (int)round($th / $r);
        $dst = imagecreatetruecolor($tw, $th);
        imagecopyresampled($dst, $src, 0, 0, (int)(($w - $cw) / 2), (int)(($h - $ch) / 2), $tw, $th, $cw, $ch);
    } elseif ($kind === 'slide') { // bandeau 16:9, 1800 × 1000
        $tw = 1800; $th = 1000; $r = max($tw / $w, $th / $h);
        $cw = (int)round($tw / $r); $ch = (int)round($th / $r);
        $dst = imagecreatetruecolor($tw, $th);
        imagecopyresampled($dst, $src, 0, 0, (int)(($w - $cw) / 2), (int)(($h - $ch) / 3), $tw, $th, $cw, $ch);
    } else {
        $r = min(1, 700 / $w, 240 / $h); $tw = max(1, (int)round($w * $r)); $th = max(1, (int)round($h * $r));
        $dst = imagecreatetruecolor($tw, $th);
        imagealphablending($dst, false); imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $w, $h);
    }
    $ok = function_exists('imagewebp') ? imagewebp($dst, "$dir/$name.webp", 82) : false;
    $path = "uploads/$name.webp";
    if (!$ok) { imagepng($dst, "$dir/$name.png"); $path = "uploads/$name.png"; }
    json_out(['ok' => true, 'path' => $path]);

case 'categories_save':
    need_admin();
    $cats = array_values(array_map(fn($c) => ['id' => preg_replace('/[^a-z0-9-]/', '', strtolower(str($c['id'] ?? '', 40))) ?: new_id(), 'name' => str($c['name'] ?? '', 40), 'image' => str($c['image'] ?? '', 120), 'on' => !empty($c['on'])], (array)(body()['categories'] ?? [])));
    db_write('categories', $cats);
    json_out(['ok' => true, 'categories' => $cats]);

case 'settings_save':
    $me = need_admin(); $b = body();
    $section = str($b['section'] ?? '', 20); $v = $b['value'] ?? null;
    $allowed = ['shop', 'template', 'logo', 'logo_tint', 'theme', 'home', 'shipping', 'payments', 'coupons', 'currencies', 'tax', 'header', 'footer', 'currency_default'];
    if ($section === 'payments' && !empty($me['demo'])) { // en démo : interrupteurs oui, clés non
        $old = settings()['payments'];
        foreach ($v as $id => &$m) if (isset($old[$id])) { $on = !empty($m['on']); $m = $old[$id]; $m['on'] = $on; }
        unset($m);
    }
    if ($section === 'payments') {
        if (!is_array($v) || !$v || array_is_list($v)) json_out(['error' => 'Réglages de paiement invalides.'], 422);
        if (!array_filter($v, fn($m) => !empty($m['on']))) json_out(['error' => 'Gardez au moins un moyen de paiement actif.'], 422);
    }
    if ($section === 'currencies') {
        $v = array_values(array_map(fn($c) => ['code' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)($c['code'] ?? '')), 0, 3)), 'name' => str($c['name'] ?? '', 40), 'symbol' => str($c['symbol'] ?? '', 6), 'rate' => max(0.0001, round((float)($c['rate'] ?? 1), 4)), 'on' => !empty($c['on'])], (array)$v));
        $v = array_values(array_filter($v, fn($c) => strlen($c['code']) === 3));
        foreach ($v as &$c) if ($c['code'] === 'EUR') { $c['rate'] = 1; $c['on'] = true; }
        unset($c);
    }
    if ($section === 'tax') $v = ['included' => !empty($v['included']), 'default_rate' => max(0, min(50, (float)($v['default_rate'] ?? 20))),
        'rates' => array_values(array_map(fn($r) => ['country' => str($r['country'] ?? '', 60), 'rate' => max(0, min(50, round((float)($r['rate'] ?? 0), 2))), 'currency' => strtoupper(str($r['currency'] ?? 'EUR', 3)), 'on' => !empty($r['on'])], array_filter((array)($v['rates'] ?? []), fn($r) => trim($r['country'] ?? '') !== '')))];
    if (!in_array($section, $allowed, true)) json_out(['error' => 'Section inconnue.'], 422);
    if ($section === 'template' && !isset(TEMPLATES[$v])) json_out(['error' => 'Template inconnu.'], 422);
    if ($section === 'theme') $v = theme_clean(is_array($v) ? $v : []);
    if ($section === 'currency_default') { $v = strtoupper(substr((string)$v, 0, 3)); if (!in_array($v, array_column(settings()['currencies'], 'code'), true)) json_out(['error' => 'Devise inconnue.'], 422); }
    if ($section === 'payments') { // ne pas effacer les clés secrètes laissées vides
        $old = settings()['payments'];
        foreach (['card' => 'secret_key', 'paypal' => 'secret', 'cmi' => 'store_key'] as $m => $k) if (($v[$m][$k] ?? '') === '') $v[$m][$k] = $old[$m][$k] ?? '';
        foreach ($v as &$m) foreach ($m as $k => $_) if (str_ends_with($k, '_set')) unset($m[$k]);
        unset($m);
    }
    db_update('settings', function (&$s) use ($section, $v) { $s[$section] = $v; });
    json_out(['ok' => true]);

case 'admin_password':
    $me = need_admin(); no_demo($me); $b = body();
    if (!password_verify((string)($b['old'] ?? ''), $me['pass'])) json_out(['error' => 'Mot de passe actuel incorrect.'], 422);
    if (strlen((string)($b['new'] ?? '')) < 10) json_out(['error' => '10 caractères minimum.'], 422);
    db_update('admins', function (&$l) use ($me, $b) { foreach ($l as &$x) if ($x['id'] === $me['id']) $x['pass'] = password_hash($b['new'], PASSWORD_DEFAULT); });
    json_out(['ok' => true]);

case 'admin_add':
    no_demo(need_admin()); $b = body();
    $mail = filter_var(str($b['email'] ?? '', 120), FILTER_VALIDATE_EMAIL);
    if (!$mail || strlen((string)($b['password'] ?? '')) < 10) json_out(['error' => 'E-mail valide et mot de passe de 10 caractères minimum.'], 422);
    $ok = db_update('admins', function (&$l) use ($mail, $b) {
        foreach ($l as $x) if (strcasecmp($x['email'], $mail) === 0) return false;
        $l[] = ['id' => new_id('a'), 'name' => str($b['name'] ?? 'Admin', 60), 'email' => $mail, 'pass' => password_hash($b['password'], PASSWORD_DEFAULT), 'created' => now()];
        return true;
    });
    if (!$ok) json_out(['error' => 'Cet e-mail est déjà administrateur.'], 422);
    json_out(['ok' => true]);

case 'admin_remove':
    $me = need_admin(); no_demo($me); $id = str(body()['id'] ?? '', 30);
    if ($id === $me['id']) json_out(['error' => 'Vous ne pouvez pas supprimer votre propre compte.'], 422);
    db_update('admins', function (&$l) use ($id) { $l = array_values(array_filter($l, fn($x) => $x['id'] !== $id)); });
    json_out(['ok' => true]);

case 'demo_reset':
    need_admin();
    ensure_seed(true);
    json_out(['ok' => true]);

default:
    json_out(['error' => 'Action inconnue.'], 404);
}
