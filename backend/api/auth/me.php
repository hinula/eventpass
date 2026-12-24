<?php
require __DIR__.'/../common.php';
if (!isset($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32));
json_out(['success'=>true,'user'=>current_user(),'csrf'=>$_SESSION['csrf']]);
