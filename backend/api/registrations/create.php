<?php
require __DIR__.'/../common.php';
$u = require_role(['customer']);
require_post_csrf();
$d = body();
$eventId = filter_var($d['event_id'] ?? null, FILTER_VALIDATE_INT);
if (!$eventId || $eventId < 1) json_out(['success'=>false,'message'=>'Geçersiz etkinlik.'], 422);
$pdo = db();
try {
    $pdo->beginTransaction();
    // Etkinlik satır kilidi aynı etkinliğe eşzamanlı kayıtları sıraya alır.
    $q = $pdo->prepare('SELECT id,capacity,reserved_count,event_date FROM events WHERE id=? FOR UPDATE');
    $q->execute([$eventId]);
    $event = $q->fetch();
    if (!$event) { $pdo->rollBack(); json_out(['success'=>false,'message'=>'Etkinlik bulunamadı.'], 404); }
    if (strtotime($event['event_date']) < time()) { $pdo->rollBack(); json_out(['success'=>false,'message'=>'Etkinlik tarihi geçmiş.'], 409); }
    if ((int)$event['reserved_count'] >= (int)$event['capacity']) { $pdo->rollBack(); json_out(['success'=>false,'message'=>'Etkinlik kontenjanı dolu.'], 409); }
    $check = $pdo->prepare('SELECT id FROM tickets WHERE event_id=? AND user_id=?');
    $check->execute([$eventId, $u['id']]);
    if ($check->fetch()) { $pdo->rollBack(); json_out(['success'=>false,'message'=>'Bu etkinlik için zaten biletiniz var.'], 409); }

    // 256-bit rastgele token. DB'de hash + AES-256-GCM şifreli hali saklanır.
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $encrypted = encrypt_ticket_token($token);
    $ins = $pdo->prepare("INSERT INTO tickets(event_id,user_id,token_hash,token_encrypted,status) VALUES(?,?,?,?,'valid')");
    $ins->execute([$eventId, $u['id'], $tokenHash, $encrypted]);
    $ticketId = (int)$pdo->lastInsertId();
    $up = $pdo->prepare('UPDATE events SET reserved_count=reserved_count+1 WHERE id=? AND reserved_count<capacity');
    $up->execute([$eventId]);
    if ($up->rowCount() !== 1) { $pdo->rollBack(); json_out(['success'=>false,'message'=>'Kontenjan dolu.'], 409); }
    $pdo->commit();
    json_out(['success'=>true,'message'=>'Bilet oluşturuldu.','ticket'=>['id'=>$ticketId,'token'=>$token]], 201);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($e->getCode() === '23000') json_out(['success'=>false,'message'=>'Bu etkinlik için zaten biletiniz bulunuyor.'], 409);
    json_out(['success'=>false,'message'=>'Bilet oluşturulamadı.'], 500);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(['success'=>false,'message'=>'Bilet oluşturulamadı.'], 500);
}
