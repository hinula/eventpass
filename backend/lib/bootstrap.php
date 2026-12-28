<?php
// Ortak altyapı: veritabanı, oturum, yanıt, yetki, CSRF
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
set_exception_handler(function (Throwable $e) {
    error_log($e);
    fail('Sunucu hatası oluştu.', 500);
});

function db(): PDO {
    static $pdo;
    return $pdo ??= new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', getenv('DB_HOST'), getenv('DB_PORT') ?: 3306, getenv('DB_NAME')),
        getenv('DB_USER'), getenv('DB_PASS'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false] + (getenv('DB_SSL') ? [PDO::MYSQL_ATTR_SSL_CA => '/etc/ssl/certs/ca-certificates.crt'] : [])
    );
}
function query(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function ok(array $data = []): never { echo json_encode(['success' => true] + $data); exit; }
function fail(string $message, int $code = 400): never {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}
function start_session(): void {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax',
        'secure' => ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https']);
    session_start();
}
function input(): array {
    // Sadece JSON POST kabul edilir (başka siteden form gönderimini engeller)
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json'))
        fail('Geçersiz istek.', 405);
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}
function text(array $d, string $key, int $max = 180): string {
    $v = $d[$key] ?? '';
    if (!is_string($v) || mb_strlen($v) > $max) fail('Geçersiz alan: ' . $key);
    return trim($v);
}
function require_role(string ...$roles): array {
    $user = $_SESSION['user'] ?? null;
    if (!$user) fail('Giriş yapmalısınız.', 401);
    if (!in_array($user['role'], $roles, true)) fail('Bu işlem için yetkiniz yok.', 403);
    return $user;
}
function require_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '') || empty($_SESSION['csrf']))
        fail('Oturum doğrulanamadı. Sayfayı yenileyin.', 403);
}
function sign_token(string $data): string { return hash_hmac('sha256', $data, getenv('TOKEN_SECRET')); }
start_session();
