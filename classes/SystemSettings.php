<?php
if (!class_exists('DBConnection')) {
    require_once dirname(__DIR__) . '/config.php';
}

class SystemSettings extends DBConnection
{
    public function __construct()
    {
        parent::__construct();
    }

    public function check_connection()
    {
        return $this->conn;
    }

    public function load_system_info()
    {
        $rows = $this->conn->fetchAll('SELECT meta_field, meta_value FROM system_info');
        foreach ($rows as $row) {
            $_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
        }
    }

    public function update_system_info()
    {
        $rows = $this->conn->fetchAll('SELECT meta_field, meta_value FROM system_info');
        $_SESSION['system_info'] = [];
        foreach ($rows as $row) {
            $_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
        }
        return true;
    }

    public function update_settings_info()
    {
        require_admin(true);

        $allowedFields = ['name', 'short_name'];
        foreach ($allowedFields as $field) {
            if (isset($_POST[$field])) {
                $val = trim((string) $_POST[$field]);
                $this->conn->execute(
                    'INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?) ON CONFLICT(meta_field) DO UPDATE SET meta_value = excluded.meta_value',
                    [$field, $val]
                );
            }
        }

        if (isset($_POST['about_us'])) {
            $cleanAbout = sanitize_rich_html((string) $_POST['about_us']);
            file_put_contents(base_app . 'about.html', $cleanAbout);
        }
        if (isset($_POST['privacy_policy'])) {
            $cleanPolicy = sanitize_rich_html((string) $_POST['privacy_policy']);
            file_put_contents(base_app . 'privacy_policy.html', $cleanPolicy);
        }

        if (isset($_FILES['img']) && !empty($_FILES['img']['tmp_name'])) {
            $check = validate_uploaded_image(
                $_FILES['img']['tmp_name'],
                $_FILES['img']['name'] ?? 'logo.png',
                (int) ($_FILES['img']['error'] ?? UPLOAD_ERR_NO_FILE),
                (int) ($_FILES['img']['size'] ?? 0)
            );
            if ($check['ok']) {
                $fname = 'uploads/' . generate_upload_filename($check['ext']);
                if (move_uploaded_file($_FILES['img']['tmp_name'], base_app . $fname)) {
                    $old = $_SESSION['system_info']['logo'] ?? '';
                    $this->conn->execute(
                        'INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?) ON CONFLICT(meta_field) DO UPDATE SET meta_value = excluded.meta_value',
                        ['logo', $fname]
                    );
                    if ($old !== '' && str_starts_with($old, 'uploads/') && is_file(base_app . $old)) {
                        @unlink(base_app . $old);
                    }
                }
            }
        }

        if (isset($_FILES['cover']) && !empty($_FILES['cover']['tmp_name'])) {
            $check = validate_uploaded_image(
                $_FILES['cover']['tmp_name'],
                $_FILES['cover']['name'] ?? 'cover.jpg',
                (int) ($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE),
                (int) ($_FILES['cover']['size'] ?? 0)
            );
            if ($check['ok']) {
                $fname = 'uploads/' . generate_upload_filename($check['ext']);
                if (move_uploaded_file($_FILES['cover']['tmp_name'], base_app . $fname)) {
                    $old = $_SESSION['system_info']['cover'] ?? '';
                    $this->conn->execute(
                        'INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?) ON CONFLICT(meta_field) DO UPDATE SET meta_value = excluded.meta_value',
                        ['cover', $fname]
                    );
                    if ($old !== '' && str_starts_with($old, 'uploads/') && is_file(base_app . $old)) {
                        @unlink(base_app . $old);
                    }
                }
            }
        }

        $update = $this->update_system_info();
        $flash = $this->set_flashdata('success', 'System Info Successfully Updated.');
        return ($update && $flash) ? 1 : 0;
    }

    public function set_userdata($field = '', $value = '')
    {
        if ($field !== '') {
            $_SESSION['userdata'][$field] = $value;
        }
    }

    public function userdata($field = '')
    {
        if ($field !== '') {
            return $_SESSION['userdata'][$field] ?? null;
        }
        return false;
    }

    public function set_flashdata($flash = '', $value = '')
    {
        if ($flash !== '' && $value !== '') {
            $_SESSION['flashdata'][$flash] = $value;
            return true;
        }
        return false;
    }

    public function chk_flashdata($flash = '')
    {
        return isset($_SESSION['flashdata'][$flash]);
    }

    public function flashdata($flash = '')
    {
        if ($flash !== '' && isset($_SESSION['flashdata'][$flash])) {
            $_tmp = $_SESSION['flashdata'][$flash];
            unset($_SESSION['flashdata'][$flash]);
            return $_tmp;
        }
        return false;
    }

    public function sess_des()
    {
        unset($_SESSION['userdata']);
        return true;
    }

    public function info($field = '')
    {
        if ($field !== '') {
            return $_SESSION['system_info'][$field] ?? false;
        }
        return false;
    }

    public function set_info($field = '', $value = '')
    {
        if ($field !== '') {
            $_SESSION['system_info'][$field] = $value;
        }
    }
}

$_settings = new SystemSettings();
if (empty($_SESSION['system_info']) || (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'SystemSettings.php')) {
    $_settings->load_system_info();
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'SystemSettings.php') {
    $action = isset($_GET['f']) ? strtolower((string) $_GET['f']) : 'none';
    switch ($action) {
        case 'update_settings':
            echo $_settings->update_settings_info();
            break;
        default:
            http_response_code(400);
            echo json_encode(['status' => 'failed', 'msg' => 'Invalid action.']);
            break;
    }
}
