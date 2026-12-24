<?php
require __DIR__.'/../common.php';
$u=require_role(['customer']); require_post_csrf(); $d=body();
$eventId=filter_var($d['event_id']??null,FILTER_VALIDATE_INT);
if(!$eventId) json_out(['success'=>false,'message'=>'Geçersiz etkinlik.'],422);
$pdo=db();
try {
 $pdo->beginTransaction();
 $q=$pdo->prepare('SELECT id,capacity,reserved_count,event_date FROM events WHERE id=? FOR UPDATE');
 $q->execute([$eventId]); $event=$q->fetch();
 if(!$event) { $pdo->rollBack(); json_out(['success'=>false,'message'=>'Etkinlik bulunamadı.'],404); }
 if(strtotime($event['event_date'])<time()) { $pdo->rollBack(); json_out(['success'=>false,'message'=>'Etkinlik tarihi geçmiş.'],409); }
 if((int)$event['reserved_count'] >= (int)$event['capacity']) { $pdo->rollBack(); json_out(['success'=>false,'message'=>'Etkinlik kontenjanı dolu.'],409); }
 $check=$pdo->prepare('SELECT id FROM tickets WHERE event_id=? AND user_id=?');
 $check->execute([$eventId,$u['id']]);
 if($check->fetch()) { $pdo->rollBack(); json_out(['success'=>false,'message'=>'Bu etkinlik için zaten biletiniz var.'],409); }
 $token=bin2hex(random_bytes(32));
 $ins=$pdo->prepare("INSERT INTO tickets(event_id,user_id,token,status) VALUES(?,?,?,'valid')");
 $ins->execute([$eventId,$u['id'],$token]);
 $up=$pdo->prepare('UPDATE events SET reserved_count=reserved_count+1 WHERE id=? AND reserved_count<capacity');
 $up->execute([$eventId]);
 if($up->rowCount()!==1) { $pdo->rollBack(); json_out(['success'=>false,'message'=>'Kontenjan dolu.'],409); }
 $ticketId=(int)$pdo->lastInsertId(); $pdo->commit();
 json_out(['success'=>true,'message'=>'Bilet oluşturuldu.','ticket'=>['id'=>$ticketId,'token'=>$token]]);
} catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); json_out(['success'=>false,'message'=>'Bilet oluşturulamadı.'],500); }
