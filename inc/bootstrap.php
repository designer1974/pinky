<?php
/* Pinky store — noyau : chemins, stockage JSON, session, sécurité. */
declare(strict_types=1);

const APP_VERSION = '1.0.0';
define('ROOT', dirname(__DIR__));

/* Données hors du dossier public quand c'est possible (Hostinger : domains/devoo.it/pinky-data) */
function data_dir(): string {
    static $dir = null;
    if ($dir) return $dir;
    $cands = [];
    if (getenv('PINKY_DATA')) $cands[] = getenv('PINKY_DATA');
    $cands[] = dirname(ROOT, 2) . '/pinky-data';
    $cands[] = ROOT . '/data';
    foreach ($cands as $c) {
        if (is_dir($c) && is_writable($c)) return $dir = $c;
        $parent = dirname($c);
        if (!is_dir($c) && is_dir($parent) && is_writable($parent) && @mkdir($c, 0750, true)) return $dir = $c;
    }
    http_response_code(500);
    exit('Dossier de données introuvable.');
}

function db_path(string $name): string { return data_dir() . '/' . $name . '.json'; }

function db_read(string $name, $default = []) {
    $f = db_path($name);
    if (!is_file($f)) return $default;
    $j = json_decode((string)file_get_contents($f), true);
    return is_array($j) ? $j : $default;
}

function db_write(string $name, $data): void {
    $f = db_path($name);
    $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
    file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
    @chmod($tmp, 0640);
    rename($tmp, $f);
}

/* Modification atomique avec verrou */
function db_update(string $name, callable $fn, $default = []) {
    $lock = fopen(data_dir() . '/.lock-' . $name, 'c');
    flock($lock, LOCK_EX);
    try {
        $data = db_read($name, $default);
        $res = $fn($data);
        db_write($name, $data);
        return $res;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

/* ---------- Session ---------- */
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('pinky_sid');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function csrf_token(): string {
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}

function check_csrf(): void {
    $t = $_SERVER['HTTP_X_CSRF'] ?? ($_POST['csrf'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) json_out(['error' => 'Session expirée, rechargez la page.'], 419);
}

function current_admin(): ?array {
    start_session();
    if (empty($_SESSION['admin'])) return null;
    foreach (db_read('admins') as $a) if ($a['id'] === $_SESSION['admin']) return $a;
    return null;
}

function current_customer(): ?array {
    start_session();
    if (empty($_SESSION['customer'])) return null;
    foreach (db_read('customers') as $c) if ($c['id'] === $_SESSION['customer']) return $c;
    return null;
}

/* ---------- Utilitaires ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function body(): array {
    static $b = null;
    if ($b !== null) return $b;
    $raw = file_get_contents('php://input');
    $b = json_decode($raw ?: '[]', true);
    if (!is_array($b)) $b = $_POST ?: [];
    return $b;
}

function now(): string { return date('c'); }
function new_id(string $p = ''): string { return $p . bin2hex(random_bytes(6)); }
function money(float $n): string { return number_format($n, 2, ',', ' ') . ' €'; }

function base_url(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function log_error(string $msg): void {
    @file_put_contents(data_dir() . '/errors.log', date('c') . ' ' . $msg . "\n", FILE_APPEND | LOCK_EX);
}

/* Limite simple des tentatives (connexion) */
function too_many(string $key, int $max = 8, int $window = 900): bool {
    $k = 'rl_' . md5($key . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $hits = array_filter(db_read('ratelimit')[$k] ?? [], fn($t) => $t > time() - $window);
    return count($hits) >= $max;
}
function hit(string $key): void {
    $k = 'rl_' . md5($key . ($_SERVER['REMOTE_ADDR'] ?? ''));
    db_update('ratelimit', function (&$d) use ($k) {
        $d[$k] = array_values(array_filter($d[$k] ?? [], fn($t) => $t > time() - 3600));
        $d[$k][] = time();
        if (count($d) > 500) $d = array_slice($d, -300, null, true);
    });
}

function security_headers(): void {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
}

require __DIR__ . '/store.php';
ensure_seed();
