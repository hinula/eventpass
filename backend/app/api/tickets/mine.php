<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$u=require_login();
$s=db()->prepare('SELECT t.id,t.token,t.status,t.created_at,e.id event_id,e.title,e.starts_at,e.location FROM tickets t JOIN events e ON e.id=t.event_id WHERE t.user_id=? ORDER BY t.created_at DESC');
$s->execute([$u['id']]); json_response(['success'=>true,'tickets'=>$s->fetchAll()]);
