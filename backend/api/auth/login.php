<?php
require '/var/www/lib/bootstrap.php';
$d = input();
if (($_SESSION['locked'] ?? 0) > time()) fail('Çok fazla deneme. 1 dakika bekleyin.', 429);
$u = query('SELECT * FROM users WHERE email=?', [strtolower(text($d, 'email'))])->fetch();
if (!$u || !password_verify((string)($d['password'] ?? ''), $u['password_hash'])) {
    $_SESSION['tries'] = ($_SESSION['tries'] ?? 0) + 1;
    if ($_SESSION['tries'] >= 5) { $_SESSION['locked'] = time() + 60; $_SESSION['tries'] = 0; }
    fail('E-posta veya şifre hatalı.', 401);
}
session_regenerate_id(true);
unset($_SESSION['tries'], $_SESSION['locked']);
$_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'role' => $u['role']];
$_SESSION['csrf'] = bin2hex(random_bytes(32));
ok(['user' => $_SESSION['user'], 'csrf' => $_SESSION['csrf']]);
