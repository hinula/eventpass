<?php
require __DIR__.'/common.php';
try { db()->query('SELECT 1'); json_out(['success'=>true,'message'=>'EventPass API çalışıyor.']); }
catch (Throwable $e) { json_out(['success'=>false,'message'=>'Servis geçici olarak kullanılamıyor.'],503); }
