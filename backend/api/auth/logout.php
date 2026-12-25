<?php
require '/var/www/lib/bootstrap.php';
input();
require_csrf();
$_SESSION = [];
session_destroy();
ok();
