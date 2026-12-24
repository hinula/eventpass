<?php
require __DIR__.'/../common.php';
$u=require_role(['admin']); require_post_csrf(); $d=body();
$title=trim((string)($d['title']??'')); $date=(string)($d['event_date']??''); $location=trim((string)($d['location']??'')); $capacity=filter_var($d['capacity']??null,FILTER_VALIDATE_INT);
if($title===''||$location===''||!$capacity||$capacity<1||strtotime($date)===false) json_out(['success'=>false,'message'=>'Etkinlik bilgilerini kontrol edin.'],422);
$q=db()->prepare('INSERT INTO events(title,description,event_date,location,capacity,created_by) VALUES(?,?,?,?,?,?)');
$q->execute([$title,trim((string)($d['description']??'')),$date,$location,$capacity,$u['id']]);
json_out(['success'=>true,'message'=>'Etkinlik oluşturuldu.','event_id'=>(int)db()->lastInsertId()],201);
