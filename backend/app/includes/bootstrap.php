<?php
declare(strict_types=1);

// Local development: frontend runs at http://localhost:3000.
// If the frontend is hosted elsewhere, add its exact origin here.
$allowedOrigins = ['http://localhost:3000', 'http://127.0.0.1:3000'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: '.$origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__.'/../config/database.php';
if(session_status()!==PHP_SESSION_ACTIVE) {
 session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']),'samesite'=>'Lax']);
 session_start();
}
header('Content-Type: application/json; charset=utf-8');
function json_response(array $data,int $status=200): never {
 http_response_code($status);
 echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
 exit;
}
function request_data(): array {
 $v=json_decode(file_get_contents('php://input') ?: '[]',true);
 return is_array($v)?$v:[];
}
function require_login(): array {
 if(empty($_SESSION['user'])) json_response(['success'=>false,'message'=>'Giriş gerekli.'],401);
 return $_SESSION['user'];
}
function require_role(array $roles): array {
 $u=require_login();
 if(!in_array($u['role'],$roles,true)) json_response(['success'=>false,'message'=>'Yetkisiz işlem.'],403);
 return $u;
}
