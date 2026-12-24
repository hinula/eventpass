<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$u=require_role(['staff','admin']);
if($_SERVER['REQUEST_METHOD']!=='POST') json_response(['success'=>false,'message'=>'POST gerekli.'],405);
$d=request_data(); $title=trim($d['title']??''); $capacity=filter_var($d['capacity']??null,FILTER_VALIDATE_INT);
if($title==='' || !$capacity || $capacity<1 || empty($d['starts_at'])) json_response(['success'=>false,'message'=>'Başlık, tarih ve pozitif kontenjan gerekli.'],422);
try {
 $date=(new DateTime($d['starts_at']))->format('Y-m-d H:i:s');
 $s=db()->prepare('INSERT INTO events(organizer_id,title,description,location,starts_at,capacity) VALUES(?,?,?,?,?,?)');
 $s->execute([$u['id'],$title,$d['description']??null,$d['location']??null,$date,$capacity]);
 json_response(['success'=>true,'event_id'=>(int)db()->lastInsertId()],201);
} catch(Throwable $e) { json_response(['success'=>false,'message'=>'Etkinlik oluşturulamadı. Tarih biçimini kontrol edin.'],422); }
