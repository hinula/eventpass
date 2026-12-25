<?php
require '/var/www/lib/bootstrap.php';
$d = input();
$name = text($d, 'name', 120);
$email = strtolower(text($d, 'email'));
$password = (string)($d['password'] ?? '');
if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) fail('Bilgileri kontrol edin (şifre en az 10 karakter).');
if (query('SELECT 1 FROM users WHERE email=?', [$email])->fetch()) fail('Bu e-posta zaten kayıtlı.', 409);
query("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'customer')", [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
ok();
