<?php
require_once __DIR__ . '/includes/D1Client.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $d1 = new D1Client();
    if ($d1->ping()) {
        http_response_code(200);
        echo json_encode(['status' => 'ok', 'database' => 'connected']);
        exit;
    }
} catch (Throwable $e) {
    // Do not expose credentials or internal stack trace on health check
}

http_response_code(503);
echo json_encode(['status' => 'error', 'database' => 'disconnected']);
