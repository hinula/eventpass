<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$s=db()->query("SELECT id,title,description,location,starts_at,capacity,reserved_count,(capacity-reserved_count) available FROM events WHERE starts_at>=NOW() ORDER BY starts_at");
json_response(['success'=>true,'events'=>$s->fetchAll()]);
