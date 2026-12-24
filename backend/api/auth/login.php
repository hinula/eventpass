<?php
require __DIR__.'/../common.php';
require_post_csrf();
$d=body(); $email=strtolower(trim((string)($d['email']??''))); $password=(string)($d['password']??'');
$q=db()->prepare('SELECT id,name,email,password_hash,role FROM users WHERE email=?');
$q->execute([$email]); $u=$q->fetch();
if (!$u || !password_verify($password,$u['password_hash'])) json_out(['success'=>false,'message'=>'E-posta veya parola hatalı.'],401);
session_regenerate_id(true);
unset($u['password_hash']); $_SESSION['user']=$u;
$_SESSION['csrf']=bin2hex(random_bytes(32));
json_out(['success'=>true,'user'=>$u,'csrf'=>$_SESSION['csrf']]);
