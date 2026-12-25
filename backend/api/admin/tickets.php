<?php
require '/var/www/lib/bootstrap.php';
require_role('admin');
ok(['tickets' => query('SELECT u.name, u.email, e.title, e.event_date, t.status FROM tickets t JOIN users u ON u.id=t.user_id JOIN events e ON e.id=t.event_id ORDER BY t.id DESC')->fetchAll()]);
