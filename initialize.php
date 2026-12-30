<?php
require_once __DIR__ . '/includes/env.php';

if (!defined('base_url')) {
    $configuredBase = env_val('APP_BASE_URL');
    if ($configuredBase !== null) {
        define('base_url', rtrim($configuredBase, '/') . '/');
    } else {
        $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower(trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0])) === 'https')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
        $proto = $isHttps ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

        $appDir = str_replace('\\', '/', realpath(__DIR__) ?: __DIR__);
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT'] !== ''
            ? str_replace('\\', '/', realpath((string) $_SERVER['DOCUMENT_ROOT']) ?: '')
            : '';

        $subPath = '';
        if ($docRoot !== '' && str_starts_with($appDir, $docRoot)) {
            $subPath = trim(substr($appDir, strlen($docRoot)), '/');
        }
        $prefix = $subPath !== '' ? '/' . $subPath . '/' : '/';
        define('base_url', $proto . '://' . $host . $prefix);
    }
}

if (!defined('base_app')) {
    define('base_app', str_replace('\\', '/', __DIR__) . '/');
}
