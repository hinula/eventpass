<?php
require '/var/www/lib/bootstrap.php';
$user = require_role('customer');
ok(['tickets' => query('SELECT t.token, t.status, e.title, e.event_date, e.location FROM tickets t JOIN events e ON e.id=t.event_id WHERE t.user_id=? ORDER BY t.id DESC', [$user['id']])->fetchAll()]);
