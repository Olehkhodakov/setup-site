<?php
require __DIR__ . '/lib.php';
$_SESSION = []; session_destroy();
setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => '/lms/']);
header('Location: /lms/login.php'); exit;
