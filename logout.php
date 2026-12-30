<?php
require_once __DIR__ . '/config.php';
$_settings->sess_des();
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}
redirect('index.php');
