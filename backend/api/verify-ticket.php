<?php
require __DIR__.'/common.php';
$u = require_role(['admin','staff']);
require_post_csrf();
$d = body();
$token = trim((string)($d['token'] ?? ''));
if (!preg_match('/^[a-f0-9]{64}$/i', $token)) json_out(['success'=>false,'message'=>'QR kod biçimi geçersiz.'], 422);
$tokenHash = hash('sha256', strtolower($token));
$pdo = db();
try {
    $pdo->beginTransaction();
    $q = $pdo->prepare('SELECT t.id,t.status,e.title,e.event_date,u.name FROM tickets t JOIN events e ON e.id=t.event_id JOIN users u ON u.id=t.user_id WHERE t.token_hash=? FOR UPDATE');
    $q->execute([$tokenHash]);
    $ticket = $q->fetch();
    if (!$ticket) { $pdo->rollBack(); json_out(['success'=>false,'message'=>'Bilet bulunamadı.'], 404); }
    if ($ticket['status'] !== 'valid') { $pdo->rollBack(); json_out(['success'=>false,'message'=>'Bu bilet daha önce kullanılmış veya iptal edilmiş.'], 409); }
    $update = $pdo->prepare("UPDATE tickets SET status='used',used_at=NOW() WHERE id=? AND status='valid'");
    $update->execute([$ticket['id']]);
    if ($update->rowCount() !== 1) { $pdo->rollBack(); json_out(['success'=>false,'message'=>'Bilet daha önce kullanılmış.'], 409); }
    $log = $pdo->prepare('INSERT INTO check_ins(ticket_id,checked_by) VALUES(?,?)');
    $log->execute([$ticket['id'], $u['id']]);
    $pdo->commit();
    json_out(['success'=>true,'message'=>'Bilet geçerli. Giriş onaylandı.','ticket'=>['event'=>$ticket['title'],'participant'=>$ticket['name'],'event_date'=>$ticket['event_date']]]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(['success'=>false,'message'=>'Doğrulama yapılamadı.'], 500);
}
