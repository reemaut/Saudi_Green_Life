<?php
session_start();
header('Content-Type: text/plain');
header('Cache-Control: no-store');
$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$code = '';
for ($i = 0; $i < 6; $i++) { $code .= $chars[random_int(0, strlen($chars)-1)]; }
$_SESSION['captcha'] = $code;
echo $code;
