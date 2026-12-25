<?php
require '/var/www/lib/bootstrap.php';
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
ok(['user' => $_SESSION['user'] ?? null, 'csrf' => $_SESSION['csrf']]);
