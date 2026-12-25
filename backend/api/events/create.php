<?php
require '/var/www/lib/bootstrap.php';
$d = input();
require_role('admin');
require_csrf();
$title = text($d, 'title'); $location = text($d, 'location');
$date = DateTime::createFromFormat('Y-m-d\TH:i', text($d, 'event_date'));
$capacity = filter_var($d['capacity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
if (!$title || !$location || !$date || !$capacity) fail('Etkinlik bilgileri geçersiz.');
query('INSERT INTO events(title,description,location,event_date,capacity) VALUES(?,?,?,?,?)',
    [$title, text($d, 'description', 2000), $location, $date->format('Y-m-d H:i:00'), $capacity]);
ok();
