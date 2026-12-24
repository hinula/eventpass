<?php
require __DIR__.'/../common.php';
$u=require_login();
$q=db()->prepare('SELECT t.id,t.token,t.status,t.created_at,e.title,e.event_date,e.location FROM tickets t JOIN events e ON e.id=t.event_id WHERE t.user_id=? ORDER BY t.created_at DESC');
$q->execute([$u['id']]);
json_out(['success'=>true,'tickets'=>$q->fetchAll()]);
