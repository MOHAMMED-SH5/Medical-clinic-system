<?php
require_once __DIR__ . '/config/session.php';
if (isLoggedIn()) {
    redirectByRole();
}
header('Location: /smart-clicnk/auth/login.php');
exit;
