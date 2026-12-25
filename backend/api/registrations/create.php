<?php
require '/var/www/lib/bootstrap.php';
// KONTENJAN + BENZERSİZ TOKEN
$d = input();
$user = require_role('customer');
require_csrf();
$eventId = (int)($d['event_id'] ?? 0);
$random = bin2hex(random_bytes(16));
$token = $random . '.' . substr(sign_token($random), 0, 32);
db()->beginTransaction();
// Koşullu güncelleme: dolu etkinlikte hiçbir satır değişmez
if (!query('UPDATE events SET reserved_count = reserved_count + 1 WHERE id=? AND reserved_count < capacity', [$eventId])->rowCount()) {
    db()->rollBack();
    fail('Kontenjan dolu veya etkinlik bulunamadı.', 409);
}
try {
    query('INSERT INTO tickets(token,user_id,event_id) VALUES(?,?,?)', [$token, $user['id'], $eventId]);
    db()->commit();
} catch (PDOException $e) {
    db()->rollBack(); // koltuk geri verilir
    if ($e->getCode() !== '23000') throw $e;
    fail('Bu etkinlik için zaten biletiniz var.', 409);
}
ok(['ticket' => ['token' => $token]]);
