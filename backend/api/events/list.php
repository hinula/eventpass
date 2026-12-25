<?php
require '/var/www/lib/bootstrap.php';
ok(['events' => query('SELECT *, capacity - reserved_count AS remaining FROM events ORDER BY event_date')->fetchAll()]);
