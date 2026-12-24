<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store');

$allowedOrigins = array_filter(array_map('trim', explode(',', getenv('APP_ALLOWED_ORIGINS') ?: 'http://localhost:3000,http://127.0.0.1:3000')));
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
    header('Vary: Origin');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (getenv('APP_COOKIE_SECURE') === 'true');
$sameSite = getenv('SESSION_SAMESITE') ?: 'Lax'; // Production cross-site deployment: None + Secure=true
session_name('eventpass_session');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => $sameSite
]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $host = getenv('DB_HOST') ?: 'db';
    $name = getenv('DB_NAME') ?: 'eventpass';
    $user = getenv('DB_USER') ?: 'eventpass_user';
    $pass = getenv('DB_PASS') ?: '';
    $pdo = new PDO("mysql:host={$host};dbname={$name};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
function json_out(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function body(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : [];
}
function require_method(string $method): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) json_out(['success'=>false,'message'=>'Geçersiz HTTP yöntemi.'], 405);
}
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): array {
    $u = current_user();
    if (!$u) json_out(['success'=>false,'message'=>'Oturum açmanız gerekiyor.'], 401);
    return $u;
}
function require_role(array $roles): array {
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) json_out(['success'=>false,'message'=>'Bu işlem için yetkiniz yok.'], 403);
    return $u;
}
function csrf_check(): void {
    $given = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $known = $_SESSION['csrf'] ?? '';
    if (!is_string($given) || $given === '' || !is_string($known) || $known === '' || !hash_equals($known, $given)) {
        json_out(['success'=>false,'message'=>'Güvenlik doğrulaması başarısız. Sayfayı yenileyin.'], 403);
    }
}
function require_post_csrf(): void {
    require_method('POST');
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $allowed = array_filter(array_map('trim', explode(',', getenv('APP_ALLOWED_ORIGINS') ?: 'http://localhost:3000,http://127.0.0.1:3000')));
    if ($origin !== '' && !in_array($origin, $allowed, true)) json_out(['success'=>false,'message'=>'İstek kaynağına izin verilmiyor.'], 403);
    csrf_check();
}
function app_key(): string {
    $key = getenv('APP_KEY') ?: '';
    if (!preg_match('/^[a-f0-9]{64}$/i', $key)) {
        json_out(['success'=>false,'message'=>'Sunucu APP_KEY yapılandırması eksik.'], 500);
    }
    return hex2bin($key);
}
function encrypt_ticket_token(string $token): string {
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($token, 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) throw new RuntimeException('Token şifrelenemedi.');
    return base64_encode($iv . $tag . $cipher);
}
function decrypt_ticket_token(string $payload): string {
    $raw = base64_decode($payload, true);
    if ($raw === false || strlen($raw) < 29) throw new RuntimeException('Bilet tokenı okunamadı.');
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($plain === false) throw new RuntimeException('Bilet tokenı çözülemedi.');
    return $plain;
}
