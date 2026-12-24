<?php
require_once __DIR__.'/../includes/bootstrap.php';
$staff=require_role(['staff','admin']);
if($_SERVER['REQUEST_METHOD']!=='POST') json_response(['success'=>false,'message'=>'POST gerekli.'],405);
$d=request_data(); $token=trim($d['token']??'');
if(!preg_match('/^[a-f0-9]{64}$/',$token)) json_response(['success'=>false,'message'=>'Token biçimi geçersiz.'],422);
$p=db();
try {
 $p->beginTransaction();
 $s=$p->prepare('SELECT t.id,t.status,t.event_id,e.organizer_id,e.title,u.name FROM tickets t JOIN events e ON e.id=t.event_id JOIN users u ON u.id=t.user_id WHERE t.token=? FOR UPDATE');
 $s->execute([$token]); $t=$s->fetch();
 if(!$t) { $p->rollBack(); json_response(['success'=>false,'message'=>'Bilet bulunamadı.'],404); }
 if($staff['role']!=='admin' && (int)$t['organizer_id']!==(int)$staff['id']) { $p->rollBack(); json_response(['success'=>false,'message'=>'Bu etkinlik için doğrulama yetkiniz yok.'],403); }
 if($t['status']!=='valid') {
  $s=$p->prepare("INSERT INTO check_ins(ticket_id,checked_by,result) VALUES(?,?,'rejected')"); $s->execute([$t['id'],$staff['id']]);
  $p->commit(); json_response(['success'=>false,'message'=>$t['status']==='used'?'Bilet daha önce kullanılmış.':'Bilet geçerli değil.','ticket_status'=>$t['status']],409);
 }
 $s=$p->prepare("UPDATE tickets SET status='used',used_at=NOW() WHERE id=? AND status='valid'"); $s->execute([$t['id']]);
 if($s->rowCount()!==1) { $p->rollBack(); json_response(['success'=>false,'message'=>'Bilet eş zamanlı kullanılmış.'],409); }
 $s=$p->prepare("INSERT INTO check_ins(ticket_id,checked_by,result) VALUES(?,?,'accepted')"); $s->execute([$t['id'],$staff['id']]);
 $p->commit(); json_response(['success'=>true,'message'=>'Bilet geçerli. Giriş onaylandı.','ticket_status'=>'used','participant'=>$t['name'],'event'=>$t['title']]);
} catch(Throwable $e) { if($p->inTransaction()) $p->rollBack(); json_response(['success'=>false,'message'=>'Doğrulama hatası.'],500); }
