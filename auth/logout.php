<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
$_SESSION = [];
session_destroy();
header('Location: /smart-clicnk/auth/login.php');
exit;
