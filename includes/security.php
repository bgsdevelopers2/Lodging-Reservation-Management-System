<?php
/**
 * Security helpers: proxy-aware secure session cookies, output escaping,
 * role/session authorization, allowlisted routing, and validated file uploads.
 */

if (!function_exists('is_https_request')) {
    function is_https_request(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $proto = strtolower(trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
            return $proto === 'https';
        }
        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        return false;
    }
}

if (!function_exists('start_secure_session')) {
    function start_secure_session(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (!headers_sent()) {
            $secure = is_https_request();
            ini_set('session.use_only_cookies', '1');
            ini_set('session.use_strict_mode', '1');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'domain' => '',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        session_start();
    }
}

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return !empty($_SESSION['userdata']['id']) && (int) $_SESSION['userdata']['id'] > 0;
    }
}

if (!function_exists('is_admin_user')) {
    function is_admin_user(): bool
    {
        return is_logged_in()
            && isset($_SESSION['userdata']['type']) && (int) $_SESSION['userdata']['type'] === 1
            && isset($_SESSION['userdata']['login_type']) && (int) $_SESSION['userdata']['login_type'] === 1;
    }
}

if (!function_exists('require_login')) {
    function require_login(bool $jsonResponse = true): void
    {
        if (is_logged_in()) {
            return;
        }
        if ($jsonResponse) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'failed', 'msg' => 'Authentication required.']);
            exit;
        }
        redirect('index.php');
        exit;
    }
}

if (!function_exists('require_admin')) {
    function require_admin(bool $jsonResponse = true): void
    {
        if (is_admin_user()) {
            return;
        }
        if ($jsonResponse) {
            http_response_code(is_logged_in() ? 403 : 401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'failed', 'msg' => 'Admin authorization required.']);
            exit;
        }
        redirect('admin/login.php');
        exit;
    }
}

if (!function_exists('sanitize_rich_html')) {
    /**
     * Strip dangerous scripts, iframes, and inline event handlers from rich HTML content.
     */
    function sanitize_rich_html(string $html): string
    {
        $html = preg_replace('#<(script|iframe|object|embed|form|meta|link)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = preg_replace('#<(script|iframe|object|embed|form|meta|link)\b[^>]*\/?>#is', '', $html) ?? '';
        $html = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = preg_replace('/(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data:text\/html):.*?\2/i', '$1=$2#$2', $html) ?? '';
        return $html;
    }
}

if (!function_exists('validate_uploaded_image')) {
    /**
     * Validate an uploaded image file by upload error, size, MIME type, and extension.
     *
     * @return array{ok: bool, error?: string, ext?: string}
     */
    function validate_uploaded_image(string $tmpPath, string $originalName, int $errorCode, int $size, int $maxBytes = 5242880): array
    {
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'File upload failed with code ' . $errorCode . '.'];
        }
        if (!is_uploaded_file($tmpPath) && !is_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Invalid uploaded file.'];
        }
        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'error' => 'Image size must be between 1 byte and 5 MB.'];
        }

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);
        if ($mime === false || !isset($allowedMimes[$mime])) {
            return ['ok' => false, 'error' => 'Only JPG, PNG, GIF, and WEBP images are allowed.'];
        }

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        if ($ext !== $allowedMimes[$mime]) {
            $ext = $allowedMimes[$mime];
        }

        return ['ok' => true, 'ext' => $ext];
    }
}

if (!function_exists('generate_upload_filename')) {
    function generate_upload_filename(string $ext): string
    {
        return time() . '_' . bin2hex(random_bytes(8)) . '.' . preg_replace('/[^a-z0-9]/', '', strtolower($ext));
    }
}
