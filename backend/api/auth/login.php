<?php
require __DIR__.'/../common.php';
require_post_csrf();
$d = body();
$email = strtolower(trim((string)($d['email'] ?? '')));
$password = (string)($d['password'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') json_out(['success'=>false,'message'=>'E-posta veya parola hatalı.'], 401);
$ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
$limit = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE email=? AND ip_address=? AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)');
$limit->execute([$email, $ip]);
if ((int)$limit->fetchColumn() >= 5) json_out(['success'=>false,'message'=>'Çok fazla başarısız deneme. 15 dakika sonra tekrar deneyin.'], 429);
$q = db()->prepare('SELECT id,name,email,password_hash,role FROM users WHERE email=?');
$q->execute([$email]);
$u = $q->fetch();
if (!$u || !password_verify($password, $u['password_hash'])) {
    $log = db()->prepare('INSERT INTO login_attempts(email,ip_address) VALUES(?,?)');
    $log->execute([$email, $ip]);
    json_out(['success'=>false,'message'=>'E-posta veya parola hatalı.'], 401);
}
$clear = db()->prepare('DELETE FROM login_attempts WHERE email=? AND ip_address=?');
$clear->execute([$email, $ip]);
session_regenerate_id(true);
unset($u['password_hash']);
$_SESSION['user'] = $u;
$_SESSION['csrf'] = bin2hex(random_bytes(32));
json_out(['success'=>true,'user'=>$u,'csrf'=>$_SESSION['csrf']]);
