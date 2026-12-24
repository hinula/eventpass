<?php
require __DIR__.'/../common.php';
$u = require_role(['admin']);
require_post_csrf();
$d = body();
$title = trim((string)($d['title'] ?? ''));
$date = trim((string)($d['event_date'] ?? ''));
$location = trim((string)($d['location'] ?? ''));
$capacity = filter_var($d['capacity'] ?? null, FILTER_VALIDATE_INT);
$description = trim((string)($d['description'] ?? ''));
$date = str_replace('T', ' ', $date);
if (strlen($date) === 16) $date .= ':00';
$dt = DateTime::createFromFormat('Y-m-d H:i:s', $date);
if ($title === '' || mb_strlen($title) > 180 || $location === '' || mb_strlen($location) > 180 || !$capacity || $capacity < 1 || !$dt || $dt->format('Y-m-d H:i:s') !== $date || $dt < new DateTime()) {
    json_out(['success'=>false,'message'=>'Etkinlik adı, konum, gelecek tarih ve pozitif kontenjan girin.'], 422);
}
$q = db()->prepare('INSERT INTO events(title,description,event_date,location,capacity,created_by) VALUES(?,?,?,?,?,?)');
$q->execute([$title, $description, $date, $location, $capacity, $u['id']]);
json_out(['success'=>true,'message'=>'Etkinlik oluşturuldu.','event_id'=>(int)db()->lastInsertId()], 201);
