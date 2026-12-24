<?php
require __DIR__.'/../common.php';
require_post_csrf();
$d = body();
$name = trim((string)($d['name'] ?? ''));
$email = strtolower(trim((string)($d['email'] ?? '')));
$password = (string)($d['password'] ?? '');
if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10 || strlen($password) > 200) {
    json_out(['success'=>false,'message'=>'Ad, geçerli e-posta ve 10-200 karakter arası parola girin.'], 422);
}
try {
    $q = db()->prepare("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'customer')");
    $q->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
    json_out(['success'=>true,'message'=>'Kayıt başarılı. Giriş yapabilirsiniz.'], 201);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') json_out(['success'=>false,'message'=>'Bu e-posta zaten kayıtlı.'], 409);
    json_out(['success'=>false,'message'=>'Kayıt işlemi tamamlanamadı.'], 500);
}
