<?php
ob_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/initialize.php';

$tz = env_val('APP_TIMEZONE', 'Asia/Manila');
@ini_set('date.timezone', $tz);
date_default_timezone_set($tz);

start_secure_session();

require_once __DIR__ . '/classes/DBConnection.php';
require_once __DIR__ . '/classes/SystemSettings.php';

$db = new DBConnection();
$conn = $db->conn;

function redirect($url = '')
{
    if (!empty($url)) {
        $target = preg_match('#^https?://#i', $url) ? $url : base_url . ltrim($url, '/');
        if (!headers_sent()) {
            header('Location: ' . $target);
            exit;
        }
        echo '<script>location.href=' . json_encode($target) . ';</script>';
        exit;
    }
}

function validate_image($file)
{
    $fallback = is_file(base_app . 'dist/img/no-image-available.png')
        ? base_url . 'dist/img/no-image-available.png'
        : base_url . 'uploads/room_1/no-image-available.png';

    if (empty($file) || !is_string($file)) {
        return $fallback;
    }

    $clean = ltrim(str_replace('\\', '/', $file), '/');
    if (str_contains($clean, '..')) {
        return $fallback;
    }

    if (is_file(base_app . $clean)) {
        return base_url . $clean;
    }

    return $fallback;
}

function isMobileDevice()
{
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if ($ua === '') {
        return false;
    }
    $patterns = ['/iphone/i', '/ipod/i', '/ipad/i', '/android/i', '/blackberry/i', '/webos/i'];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $ua)) {
            return true;
        }
    }
    return false;
}
