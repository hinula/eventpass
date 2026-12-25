<?php
require '/var/www/lib/bootstrap.php';
// BİLET DOĞRULAMA API'si
$d = input();
require_role('admin', 'staff');
require_csrf();
$token = text($d, 'token', 100);
[$random, $sig] = array_pad(explode('.', $token, 2), 2, '');
if (!hash_equals(substr(sign_token($random), 0, 32), $sig)) fail('Geçersiz veya sahte bilet.', 404);
// Tek sorguda kontrol ve işaretleme: aynı bilet iki kez geçemez
$used = query("UPDATE tickets SET status='used', used_at=NOW() WHERE token=? AND status='valid'", [$token])->rowCount();
$t = query('SELECT u.name AS participant, e.title AS event FROM tickets t JOIN users u ON u.id=t.user_id JOIN events e ON e.id=t.event_id WHERE t.token=?', [$token])->fetch();
if (!$t) fail('Bilet bulunamadı.', 404);
if (!$used) fail('Bu bilet daha önce kullanılmış.', 409);
ok(['message' => 'Bilet geçerli.', 'ticket' => $t]);
