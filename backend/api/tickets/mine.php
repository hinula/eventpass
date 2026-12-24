<?php
require __DIR__.'/../common.php';
$u = require_login();
$q = db()->prepare('SELECT t.id,t.token_encrypted,t.status,t.created_at,e.title,e.event_date,e.location FROM tickets t JOIN events e ON e.id=t.event_id WHERE t.user_id=? ORDER BY t.created_at DESC');
$q->execute([$u['id']]);
$tickets = [];
foreach ($q->fetchAll() as $row) {
    $tickets[] = [
        'id'=>(int)$row['id'],
        'token'=>decrypt_ticket_token($row['token_encrypted']),
        'status'=>$row['status'],
        'created_at'=>$row['created_at'],
        'title'=>$row['title'],
        'event_date'=>$row['event_date'],
        'location'=>$row['location']
    ];
}
json_out(['success'=>true,'tickets'=>$tickets]);
