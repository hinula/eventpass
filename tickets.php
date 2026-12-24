<?php
require_once __DIR__.'/../../includes/bootstrap.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['success'=>false,'message'=>'GET gerekli.'],405);
}
$sql = "SELECT t.id, t.token, t.status, t.created_at, t.used_at,
               e.id AS event_id, e.title AS event_title,
               u.id AS user_id, u.name AS participant_name, u.email
        FROM tickets t
        JOIN events e ON e.id=t.event_id
        JOIN users u ON u.id=t.user_id
        ORDER BY t.created_at DESC";
try {
    $rows = db()->query($sql)->fetchAll();
    json_response(['success'=>true,'tickets'=>$rows]);
} catch (Throwable $e) {
    json_response(['success'=>false,'message'=>'Biletler listelenemedi.'],500);
}
