<?php
require_once __DIR__.'/../../includes/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST') json_response(['success'=>false,'message'=>'POST gerekli.'],405);
$d=request_data(); $name=trim($d['name']??''); $email=strtolower(trim($d['email']??'')); $pw=$d['password']??'';
if($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($pw)<8) json_response(['success'=>false,'message'=>'Ad, geçerli e-posta ve en az 8 karakter parola gerekli.'],422);
try {
 $s=db()->prepare('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)');
 $s->execute([$name,$email,password_hash($pw,PASSWORD_DEFAULT)]);
 json_response(['success'=>true,'message'=>'Kayıt başarılı.'],201);
} catch(PDOException $e) {
 if($e->getCode()==='23000') json_response(['success'=>false,'message'=>'E-posta zaten kayıtlı.'],409);
 json_response(['success'=>false,'message'=>'Kayıt hatası.'],500);
}
