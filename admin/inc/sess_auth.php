<?php
start_secure_session();

$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$isLoginPage = str_ends_with($scriptName, '/admin/login.php') || basename($scriptName) === 'login.php';

if (!$isLoginPage && !is_admin_user()) {
    if (is_logged_in()) {
        redirect('index.php');
    }
    redirect('admin/login.php');
}

if ($isLoginPage && is_admin_user()) {
    redirect('admin/index.php');
}
