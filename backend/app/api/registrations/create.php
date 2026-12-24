<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$u=require_login();
if($_SERVER['REQUEST_METHOD']!=='POST') json_response(['success'=>false,'message'=>'POST gerekli.'],405);
$d=request_data(); $eventId=filter_var($d['event_id']??null,FILTER_VALIDATE_INT);
if(!$eventId || $eventId<1) json_response(['success'=>false,'message'=>'event_id gerekli.'],422);
$p=db();
try {
 $p->beginTransaction();
 $s=$p->prepare('SELECT id,capacity,reserved_count,starts_at FROM events WHERE id=? FOR UPDATE'); $s->execute([$eventId]); $ev=$s->fetch();
 if(!$ev) { $p->rollBack(); json_response(['success'=>false,'message'=>'Etkinlik bulunamadı.'],404); }
 if(strtotime($ev['starts_at'])<=time()) { $p->rollBack(); json_response(['success'=>false,'message'=>'Kayıt süresi sona ermiş.'],409); }
 if((int)$ev['reserved_count'] >= (int)$ev['capacity']) { $p->rollBack(); json_response(['success'=>false,'message'=>'Kontenjan dolu.'],409); }
 $s=$p->prepare("SELECT id FROM registrations WHERE event_id=? AND user_id=? AND status='active'"); $s->execute([$eventId,$u['id']]);
 if($s->fetch()) { $p->rollBack(); json_response(['success'=>false,'message'=>'Zaten kayıtlısınız.'],409); }
 $s=$p->prepare("INSERT INTO registrations(event_id,user_id,status) VALUES(?,?,'active')"); $s->execute([$eventId,$u['id']]); $rid=(int)$p->lastInsertId();
 $token=bin2hex(random_bytes(32));
 $s=$p->prepare("INSERT INTO tickets(registration_id,event_id,user_id,token,status) VALUES(?,?,?,?,'valid')"); $s->execute([$rid,$eventId,$u['id'],$token]);
 $s=$p->prepare('UPDATE events SET reserved_count=reserved_count+1 WHERE id=?'); $s->execute([$eventId]);
 $p->commit();
 json_response(['success'=>true,'message'=>'Kayıt tamamlandı.','ticket'=>['token'=>$token,'status'=>'valid']],201);
} catch(Throwable $e) { if($p->inTransaction()) $p->rollBack(); json_response(['success'=>false,'message'=>'Kayıt oluşturulamadı.'],500); }
