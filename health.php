<?php
require_once __DIR__.'/../includes/bootstrap.php';
try { db()->query('SELECT 1'); json_response(['success'=>true,'message'=>'EventPass API çalışıyor.']); }
catch(Throwable $e) { json_response(['success'=>false,'message'=>'DB bağlantısı kurulamadı.'],500); }
