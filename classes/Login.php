<?php
require_once dirname(__DIR__) . '/config.php';

class Login extends DBConnection
{
    private $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function index()
    {
        http_response_code(403);
        echo '<h1>Access Denied</h1> <a href="' . e(base_url) . '">Go Back.</a>';
    }

    private function verifyPasswordAndMigrate(string $plain, string $storedHash, int $userId): bool
    {
        if (password_verify($plain, $storedHash)) {
            if (password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
                $newHash = password_hash($plain, PASSWORD_DEFAULT);
                $this->conn->execute('UPDATE users SET password = ? WHERE id = ?', [$newHash, $userId]);
            }
            return true;
        }
        return false;
    }

    public function login()
    {
        header('Content-Type: application/json; charset=utf-8');
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            return json_encode(['status' => 'incorrect']);
        }

        $user = $this->conn->fetchOne('SELECT * FROM users WHERE username = ? AND type = 1 LIMIT 1', [$username]);
        if ($user && $this->verifyPasswordAndMigrate($password, (string) $user['password'], (int) $user['id'])) {
            session_regenerate_id(true);
            $_SESSION['userdata'] = [];
            foreach ($user as $k => $v) {
                if (!is_numeric($k) && $k !== 'password') {
                    $this->settings->set_userdata($k, $v);
                }
            }
            $this->settings->set_userdata('login_type', 1);
            $this->conn->execute("UPDATE users SET last_login = datetime('now') WHERE id = ?", [(int) $user['id']]);
            return json_encode(['status' => 'success']);
        }

        return json_encode(['status' => 'incorrect']);
    }

    public function login_user()
    {
        header('Content-Type: application/json; charset=utf-8');
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            return json_encode(['status' => 'incorrect']);
        }

        $user = $this->conn->fetchOne('SELECT * FROM users WHERE username = ? LIMIT 1', [$username]);
        if ($user && $this->verifyPasswordAndMigrate($password, (string) $user['password'], (int) $user['id'])) {
            session_regenerate_id(true);
            $_SESSION['userdata'] = [];
            foreach ($user as $k => $v) {
                if (!is_numeric($k) && $k !== 'password') {
                    $this->settings->set_userdata($k, $v);
                }
            }
            $isAdmin = ((int) ($user['type'] ?? 0) === 1);
            $this->settings->set_userdata('login_type', $isAdmin ? 1 : 0);
            $this->conn->execute("UPDATE users SET last_login = datetime('now') WHERE id = ?", [(int) $user['id']]);
            $resp = ['status' => 'success'];
            if ($isAdmin) {
                $resp['redirect'] = 'admin/';
            }
            return json_encode($resp);
        }

        return json_encode(['status' => 'incorrect']);
    }

    public function logout()
    {
        $wasAdmin = is_admin_user();
        $this->settings->sess_des();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        redirect($wasAdmin ? 'admin/login.php' : 'index.php');
    }
}

$action = isset($_GET['f']) ? strtolower((string) $_GET['f']) : 'none';
$auth = new Login();
switch ($action) {
    case 'login':
        echo $auth->login();
        break;
    case 'login_user':
        echo $auth->login_user();
        break;
    case 'logout':
        $auth->logout();
        break;
    default:
        $auth->index();
        break;
}
