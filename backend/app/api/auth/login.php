<?php
require_once __DIR__.'/../../includes/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST') json_response(['success'=>false,'message'=>'POST gerekli.'],405);
$d=request_data(); $email=strtolower(trim($d['email']??'')); $pw=$d['password']??'';
$s=db()->prepare('SELECT id,name,email,password_hash,role FROM users WHERE email=?'); $s->execute([$email]); $u=$s->fetch();
if(!$u || !password_verify($pw,$u['password_hash'])) json_response(['success'=>false,'message'=>'E-posta veya parola hatalı.'],401);
session_regenerate_id(true); unset($u['password_hash']); $_SESSION['user']=$u;
json_response(['success'=>true,'user'=>$u]);
