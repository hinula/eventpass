<?php
require __DIR__.'/../common.php';
$q=db()->query("SELECT id,title,description,event_date,location,capacity,reserved_count,(capacity-reserved_count) AS remaining FROM events WHERE event_date >= NOW() ORDER BY event_date");
json_out(['success'=>true,'events'=>$q->fetchAll()]);
