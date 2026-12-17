<?php
/* Paiements : Stripe (cartes internationales, Apple Pay, Google Pay), PayPal, virement, à la livraison.
   Sans clés API, le module fonctionne en mode démo (paiement simulé, aucun débit). */

function http_call(string $method, string $url, array $headers = [], $body = null, ?string $userpwd = null): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers]);
    if ($userpwd) curl_setopt($ch, CURLOPT_USERPWD, $userpwd);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) { log_error("HTTP $url : $err"); return ['_code' => 0, '_error' => $err]; }
    $j = json_decode($raw, true) ?: [];
    $j['_code'] = $code;
    if ($code >= 400) log_error("HTTP $code $url : " . substr($raw, 0, 400));
    return $j;
}

function payment_is_live(string $method): bool {
    $p = settings()['payments'];
    if ($method === 'cmi') return ($p['cmi']['client_id'] ?? '') !== '' && ($p['cmi']['store_key'] ?? '') !== '';
    if ($method === 'card' || $method === 'wallets') return ($p['card']['secret_key'] ?? '') !== '';
    if ($method === 'paypal') return ($p['paypal']['client_id'] ?? '') !== '' && ($p['paypal']['secret'] ?? '') !== '';
    return false;
}

/* ---------- Stripe Checkout ---------- */
function stripe_start(array $o): array {
    $sk = settings()['payments']['card']['secret_key'];
    $f = [
        'mode' => 'payment',
        'success_url' => base_url() . '/paiement.php?m=stripe&o=' . rawurlencode($o['id']) . '&sid={CHECKOUT_SESSION_ID}',
        'cancel_url' => base_url() . '/paiement.php?m=cancel&o=' . rawurlencode($o['id']),
        'customer_email' => $o['email'],
        'client_reference_id' => $o['id'],
        'metadata[order]' => $o['id'],
        'locale' => 'fr',
    ];
    $i = 0;
    foreach ($o['items'] as $it) {
        $f["line_items[$i][quantity]"] = $it['qty'];
        $f["line_items[$i][price_data][currency]"] = strtolower($o['currency'] ?? 'eur');
        $f["line_items[$i][price_data][unit_amount]"] = (int)round($it['price'] * 100);
        $f["line_items[$i][price_data][product_data][name]"] = $it['name'] . ' — ' . $it['color'] . ' / ' . $it['size'];
        $i++;
    }
    $extra = $o['shipping'] + ($o['fee'] ?? 0) + (empty($o['tax_included']) ? ($o['tax'] ?? 0) : 0);
    if ($extra > 0) {
        $f["line_items[$i][quantity]"] = 1;
        $f["line_items[$i][price_data][currency]"] = strtolower($o['currency'] ?? 'eur');
        $f["line_items[$i][price_data][unit_amount]"] = (int)round($extra * 100);
        $f["line_items[$i][price_data][product_data][name]"] = empty($o['tax_included']) ? 'Livraison et taxes' : 'Livraison';
    }
    if ($o['discount'] > 0) {
        $c = http_call('POST', 'https://api.stripe.com/v1/coupons', [], http_build_query(['amount_off' => (int)round($o['discount'] * 100), 'currency' => strtolower($o['currency'] ?? 'eur'), 'duration' => 'once', 'name' => $o['coupon'] ?: 'Remise']), $sk . ':');
        if (!empty($c['id'])) $f['discounts[0][coupon]'] = $c['id'];
    }
    $r = http_call('POST', 'https://api.stripe.com/v1/checkout/sessions', [], http_build_query($f), $sk . ':');
    if (empty($r['url'])) return ['error' => 'Le paiement par carte est momentanément indisponible.'];
    return ['redirect' => $r['url'], 'ref' => $r['id']];
}

function stripe_verify(string $sid): bool {
    $sk = settings()['payments']['card']['secret_key'];
    $r = http_call('GET', 'https://api.stripe.com/v1/checkout/sessions/' . rawurlencode($sid), [], null, $sk . ':');
    return ($r['payment_status'] ?? '') === 'paid';
}

/* ---------- PayPal Orders v2 ---------- */
function paypal_base(): string {
    return (settings()['payments']['paypal']['mode'] ?? 'sandbox') === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
}
function paypal_token(): ?string {
    $p = settings()['payments']['paypal'];
    $r = http_call('POST', paypal_base() . '/v1/oauth2/token', ['Content-Type: application/x-www-form-urlencoded'], 'grant_type=client_credentials', $p['client_id'] . ':' . $p['secret']);
    return $r['access_token'] ?? null;
}
function paypal_start(array $o): array {
    $t = paypal_token();
    if (!$t) return ['error' => 'PayPal est momentanément indisponible.'];
    $body = json_encode([
        'intent' => 'CAPTURE',
        'purchase_units' => [['reference_id' => $o['id'], 'invoice_id' => $o['id'], 'amount' => paypal_amount($o)]],
        'payment_source' => ['paypal' => ['experience_context' => [
            'brand_name' => settings()['shop']['name'], 'locale' => 'fr-FR', 'user_action' => 'PAY_NOW', 'shipping_preference' => 'NO_SHIPPING',
            'return_url' => base_url() . '/paiement.php?m=paypal&o=' . rawurlencode($o['id']),
            'cancel_url' => base_url() . '/paiement.php?m=cancel&o=' . rawurlencode($o['id']),
        ]]],
    ]);
    $r = http_call('POST', paypal_base() . '/v2/checkout/orders', ['Content-Type: application/json', 'Authorization: Bearer ' . $t], $body);
    foreach ($r['links'] ?? [] as $l) if (in_array($l['rel'], ['payer-action', 'approve'], true)) return ['redirect' => $l['href'], 'ref' => $r['id']];
    return ['error' => 'PayPal est momentanément indisponible.'];
}
/* PayPal n'accepte pas toutes les devises (ex. MAD) : on facture alors l'équivalent en euros */
function paypal_amount(array $o): array {
    $ok = ['EUR', 'USD', 'GBP', 'CHF', 'CAD', 'AUD', 'JPY', 'SEK', 'NOK', 'DKK', 'PLN', 'CZK', 'HUF'];
    $cur = $o['currency'] ?? 'EUR';
    if (in_array($cur, $ok, true)) return ['currency_code' => $cur, 'value' => number_format($o['total'], 2, '.', '')];
    return ['currency_code' => 'EUR', 'value' => number_format($o['total'] / max(0.0001, (float)($o['rate'] ?? 1)), 2, '.', '')];
}
function paypal_capture(string $ppId): bool {
    $t = paypal_token();
    if (!$t) return false;
    $r = http_call('POST', paypal_base() . '/v2/checkout/orders/' . rawurlencode($ppId) . '/capture', ['Content-Type: application/json', 'Authorization: Bearer ' . $t], '{}');
    return ($r['status'] ?? '') === 'COMPLETED';
}

/* ---------- Changement de statut + historique ---------- */
function set_order_status(string $id, string $status, string $note = '', array $extra = []): ?array {
    return db_update('orders', function (&$orders) use ($id, $status, $note, $extra) {
        foreach ($orders as &$o) {
            if ($o['id'] !== $id) continue;
            $was = $o['status'];
            foreach ($extra as $k => $v) $o[$k] = $v;
            if ($status !== $was) {
                $o['status'] = $status;
                $o['history'][] = ['status' => $status, 'at' => now(), 'note' => $note ?: status_label($status)];
                if ($status === 'paid' && $was === 'pending') stock_take($o['items']);
            }
            return $o;
        }
        return null;
    });
}

function stock_take(array $items): void {
    db_update('products', function (&$ps) use ($items) {
        foreach ($ps as &$p) foreach ($items as $it) if ($p['id'] === $it['id']) $p['stock'] = max(0, (int)$p['stock'] - (int)$it['qty']);
    });
}

/* ---------- CMI (Maroc) : page de paiement hébergée 3D Secure ---------- */
function cmi_gateway(): string {
    return (settings()['payments']['cmi']['mode'] ?? 'test') === 'live' ? 'https://payment.cmi.co.ma/fim/est3Dgate' : 'https://testpayment.cmi.co.ma/fim/est3Dgate';
}
function cmi_hash(array $fields, string $storeKey): string {
    $fields = array_filter($fields, fn($k) => !in_array(strtolower((string)$k), ['hash', 'encoding'], true), ARRAY_FILTER_USE_KEY);
    uksort($fields, 'strcasecmp');
    $esc = fn($v) => str_replace(['\\', '|'], ['\\\\', '\\|'], trim((string)$v));
    $plain = implode('|', array_map($esc, array_values($fields))) . '|' . $esc($storeKey);
    return base64_encode(pack('H*', hash('sha512', $plain)));
}
function cmi_start(array $o): array {
    $m = settings()['payments']['cmi'];
    $amountMad = ($o['currency'] ?? 'EUR') === 'MAD' ? $o['total'] : round($o['total'] / max(0.0001, (float)($o['rate'] ?? 1)) * (float)currency('MAD')['rate'], 2);
    $f = [
        'clientid' => $m['client_id'], 'amount' => number_format($amountMad, 2, '.', ''), 'currency' => '504', 'oid' => $o['id'],
        'okUrl' => base_url() . '/paiement.php?m=cmi&o=' . rawurlencode($o['id']), 'failUrl' => base_url() . '/paiement.php?m=cmi&echec=1&o=' . rawurlencode($o['id']),
        'callbackUrl' => base_url() . '/cmi-callback.php', 'shopurl' => base_url() . '/', 'TranType' => 'PreAuth', 'storetype' => '3D_PAY_HOSTING',
        'hashAlgorithm' => 'ver3', 'lang' => 'fr', 'rnd' => (string)microtime(true), 'refreshtime' => '5', 'AutoRedirect' => 'true', 'encoding' => 'UTF-8',
        'BillToName' => $o['name'], 'email' => $o['email'], 'tel' => $o['phone'] ?? '',
    ];
    $f['hash'] = cmi_hash($f, $m['store_key']);
    return ['post' => ['url' => cmi_gateway(), 'fields' => $f], 'ref' => $o['id']];
}
