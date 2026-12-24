<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$_SESSION=[]; session_destroy(); json_response(['success'=>true,'message'=>'Çıkış yapıldı.']);
