<?php
require __DIR__.'/../common.php';
require_role(['admin']);
$q=db()->query('SELECT t.id,t.status,t.created_at,u.name,u.email,e.title,e.event_date FROM tickets t JOIN users u ON u.id=t.user_id JOIN events e ON e.id=t.event_id ORDER BY t.created_at DESC');
json_out(['success'=>true,'tickets'=>$q->fetchAll()]);
