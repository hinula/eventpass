<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
$origin = getenv('APP_ALLOWED_ORIGIN') ?: 'http://localhost:3000';
$sentOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($sentOrigin === $origin) {
    header("Access-Control-Allow-Origin: $origin");
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('eventpass_session');
session_set_cookie_params([
  'lifetime' => 0, 'path' => '/', 'secure' => $isHttps,
  'httponly' => true, 'samesite' => 'Lax'
]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $host = getenv('DB_HOST') ?: 'db';
    $name = getenv('DB_NAME') ?: 'eventpass';
    $user = getenv('DB_USER') ?: 'eventpass_user';
    $pass = getenv('DB_PASS') ?: '';
    $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false
    ]);
    return $pdo;
}
function json_out(array $data, int $status=200): never {
    http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit;
}
function body(): array {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}
function require_method(string $method): void {
    if ($_SERVER['REQUEST_METHOD'] !== $method) json_out(['success'=>false,'message'=>'Geçersiz HTTP yöntemi.'],405);
}
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): array {
    $u = current_user();
    if (!$u) json_out(['success'=>false,'message'=>'Oturum açmanız gerekiyor.'],401);
    return $u;
}
function require_role(array $roles): array {
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) json_out(['success'=>false,'message'=>'Bu işlem için yetkiniz yok.'],403);
    return $u;
}
function csrf_check(): void {
    $given = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$given || !hash_equals($_SESSION['csrf'] ?? '', $given)) {
        json_out(['success'=>false,'message'=>'Güvenlik doğrulaması başarısız. Sayfayı yenileyin.'],403);
    }
}
function require_post_csrf(): void { require_method('POST'); csrf_check(); }
