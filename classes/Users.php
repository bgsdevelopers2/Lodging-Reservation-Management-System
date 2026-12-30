<?php
require_once dirname(__DIR__) . '/config.php';

class Users extends DBConnection
{
    private $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function save_users()
    {
        require_admin(true);

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $firstname = trim((string) ($_POST['firstname'] ?? ''));
        $lastname = trim((string) ($_POST['lastname'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $contact = trim((string) ($_POST['contact'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($firstname === '' || $lastname === '' || $username === '') {
            return 2;
        }

        $dup = $this->conn->fetchOne(
            'SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1',
            [$username, $id]
        );
        if ($dup) {
            return 3;
        }

        $avatarPath = null;
        if (isset($_FILES['img']) && !empty($_FILES['img']['tmp_name'])) {
            $check = validate_uploaded_image(
                $_FILES['img']['tmp_name'],
                $_FILES['img']['name'] ?? 'avatar.png',
                (int) ($_FILES['img']['error'] ?? UPLOAD_ERR_NO_FILE),
                (int) ($_FILES['img']['size'] ?? 0)
            );
            if (!$check['ok']) {
                return 2;
            }
            $fname = 'uploads/' . generate_upload_filename($check['ext']);
            if (move_uploaded_file($_FILES['img']['tmp_name'], base_app . $fname)) {
                $avatarPath = $fname;
            }
        }

        if ($id === 0) {
            if ($password === '') {
                return 2;
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $type = isset($_POST['type']) && in_array((int) $_POST['type'], [0, 1], true) ? (int) $_POST['type'] : 1;
            $this->conn->execute(
                "INSERT INTO users (firstname, lastname, email, contact, username, password, avatar, type, date_added, date_updated) VALUES (?, ?, ?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))",
                [$firstname, $lastname, $email, $contact, $username, $hash, $avatarPath, $type]
            );
            $this->settings->set_flashdata('success', 'User Details successfully saved.');
            return 1;
        }

        $existing = $this->conn->fetchOne('SELECT * FROM users WHERE id = ? LIMIT 1', [$id]);
        if (!$existing) {
            return 2;
        }

        $fields = ['firstname = ?', 'lastname = ?', 'username = ?', "date_updated = datetime('now')"];
        $params = [$firstname, $lastname, $username];

        if ($email !== '') {
            $fields[] = 'email = ?';
            $params[] = $email;
        }
        if ($contact !== '') {
            $fields[] = 'contact = ?';
            $params[] = $contact;
        }
        if ($password !== '') {
            $fields[] = 'password = ?';
            $params[] = password_hash($password, PASSWORD_DEFAULT);
        }
        if ($avatarPath !== null) {
            $fields[] = 'avatar = ?';
            $params[] = $avatarPath;
            $oldAvatar = (string) ($existing['avatar'] ?? '');
            if ($oldAvatar !== '' && str_starts_with($oldAvatar, 'uploads/') && is_file(base_app . $oldAvatar)) {
                @unlink(base_app . $oldAvatar);
            }
        }

        $params[] = $id;
        $this->conn->execute('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?', $params);

        if ($id === (int) $this->settings->userdata('id')) {
            $this->settings->set_userdata('firstname', $firstname);
            $this->settings->set_userdata('lastname', $lastname);
            $this->settings->set_userdata('username', $username);
            if ($avatarPath !== null) {
                $this->settings->set_userdata('avatar', $avatarPath);
            }
        }

        $this->settings->set_flashdata('success', 'User Details successfully updated.');
        return 1;
    }

    public function delete_users()
    {
        require_admin(true);
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0 || $id === (int) $this->settings->userdata('id')) {
            return 0;
        }
        $res = $this->conn->execute('DELETE FROM users WHERE id = ?', [$id]);
        if ($res['changes'] > 0) {
            $this->settings->set_flashdata('success', 'User Details successfully deleted.');
            return 1;
        }
        return 0;
    }
}

$users = new Users();
$action = isset($_GET['f']) ? strtolower((string) $_GET['f']) : 'none';
switch ($action) {
    case 'save':
        echo $users->save_users();
        break;
    case 'delete':
        echo $users->delete_users();
        break;
    default:
        http_response_code(400);
        echo json_encode(['status' => 'failed', 'msg' => 'Invalid action.']);
        break;
}
