<?php
require_once dirname(__DIR__) . '/config.php';

class Master extends DBConnection
{
    private $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    private function jsonResp(array $data): string
    {
        header('Content-Type: application/json; charset=utf-8');
        return json_encode($data);
    }

    public function save_accommodation()
    {
        require_admin(true);

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $accommodation = trim((string) ($_POST['accommodation'] ?? ''));
        $description = sanitize_rich_html((string) ($_POST['description'] ?? ''));
        $price = is_numeric($_POST['price'] ?? null) ? (float) $_POST['price'] : -1;

        if ($accommodation === '' || $price < 0) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Valid accommodation name and non-negative price are required.']);
        }

        if ($id === 0) {
            $this->conn->execute(
                "INSERT INTO accommodations (accommodation, description, price, date_created, date_updated) VALUES (?, ?, ?, datetime('now'), datetime('now'))",
                [$accommodation, $description, $price]
            );
            $this->settings->set_flashdata('success', 'New Accommodation successfully saved.');
        } else {
            $this->conn->execute(
                "UPDATE accommodations SET accommodation = ?, description = ?, price = ?, date_updated = datetime('now') WHERE id = ?",
                [$accommodation, $description, $price, $id]
            );
            $this->settings->set_flashdata('success', 'Accommodation successfully updated.');
        }

        return $this->jsonResp(['status' => 'success']);
    }

    public function delete_accommodation()
    {
        require_admin(true);

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Invalid accommodation ID.']);
        }

        $res = $this->conn->execute('DELETE FROM accommodations WHERE id = ?', [$id]);
        if ($res['changes'] > 0) {
            $this->settings->set_flashdata('success', 'Accommodation successfully deleted.');
            return $this->jsonResp(['status' => 'success']);
        }

        return $this->jsonResp(['status' => 'failed', 'msg' => 'Accommodation not found.']);
    }

    public function save_room()
    {
        require_admin(true);

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $room = trim((string) ($_POST['room'] ?? ''));
        $description = sanitize_rich_html((string) ($_POST['description'] ?? ''));
        $price = is_numeric($_POST['price'] ?? null) ? (float) $_POST['price'] : -1;
        $status = isset($_POST['status']) && in_array((int) $_POST['status'], [0, 1], true) ? (int) $_POST['status'] : 1;

        if ($room === '' || $price < 0) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Valid room name and non-negative price are required.']);
        }

        if ($id === 0) {
            $res = $this->conn->execute(
                "INSERT INTO room_list (room, description, price, status, upload_path, date_created, date_updated) VALUES (?, ?, ?, ?, NULL, datetime('now'), datetime('now'))",
                [$room, $description, $price, $status]
            );
            $id = (int) $res['last_insert_id'];
        } else {
            $this->conn->execute(
                "UPDATE room_list SET room = ?, description = ?, price = ?, status = ?, date_updated = datetime('now') WHERE id = ?",
                [$room, $description, $price, $status, $id]
            );
        }

        if ($id > 0 && isset($_FILES['img']) && is_array($_FILES['img']['tmp_name'] ?? null)) {
            $hasUpload = false;
            foreach ($_FILES['img']['tmp_name'] as $tmp) {
                if (!empty($tmp)) {
                    $hasUpload = true;
                    break;
                }
            }

            if ($hasUpload) {
                $relDir = 'uploads/room_' . $id;
                $absDir = base_app . $relDir;
                if (!is_dir($absDir)) {
                    mkdir($absDir, 0775, true);
                }
                $this->conn->execute('UPDATE room_list SET upload_path = ? WHERE id = ?', [$relDir, $id]);

                foreach ($_FILES['img']['tmp_name'] as $k => $tmpPath) {
                    if (empty($tmpPath)) {
                        continue;
                    }
                    $check = validate_uploaded_image(
                        $tmpPath,
                        $_FILES['img']['name'][$k] ?? 'room.jpg',
                        (int) ($_FILES['img']['error'][$k] ?? UPLOAD_ERR_NO_FILE),
                        (int) ($_FILES['img']['size'][$k] ?? 0)
                    );
                    if (!$check['ok']) {
                        return $this->jsonResp(['status' => 'failed', 'msg' => $check['error']]);
                    }
                    $dest = $absDir . '/' . generate_upload_filename($check['ext']);
                    move_uploaded_file($tmpPath, $dest);
                }
            }
        }

        $this->settings->set_flashdata('success', 'Room successfully saved.');
        return $this->jsonResp(['status' => 'success', 'id' => $id]);
    }

    public function delete_room()
    {
        require_admin(true);

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Invalid room ID.']);
        }

        $res = $this->conn->execute('DELETE FROM room_list WHERE id = ?', [$id]);
        if ($res['changes'] > 0) {
            $dir = base_app . 'uploads/room_' . $id;
            if (is_dir($dir)) {
                $files = scandir($dir);
                if (is_array($files)) {
                    foreach ($files as $img) {
                        if ($img !== '.' && $img !== '..' && is_file($dir . '/' . $img)) {
                            @unlink($dir . '/' . $img);
                        }
                    }
                }
                @rmdir($dir);
            }
            $this->settings->set_flashdata('success', 'Room successfully deleted.');
            return $this->jsonResp(['status' => 'success']);
        }

        return $this->jsonResp(['status' => 'failed', 'msg' => 'Room not found.']);
    }

    public function delete_p_img()
    {
        require_admin(true);

        $rawPath = trim((string) ($_POST['path'] ?? ''));
        $rawPath = ltrim(str_replace('\\', '/', $rawPath), '/');
        if ($rawPath === '' || str_contains($rawPath, '..') || !preg_match('#^uploads/room_\d+/[^/]+$#', $rawPath)) {
            return $this->jsonResp(['status' => 'failed', 'error' => 'Invalid image path.']);
        }

        $uploadsRoot = realpath(base_app . 'uploads');
        $targetFile = realpath(base_app . $rawPath);
        if ($uploadsRoot === false || $targetFile === false || !str_starts_with($targetFile, $uploadsRoot) || !is_file($targetFile)) {
            return $this->jsonResp(['status' => 'failed', 'error' => 'File does not exist.']);
        }

        if (@unlink($targetFile)) {
            return $this->jsonResp(['status' => 'success']);
        }

        return $this->jsonResp(['status' => 'failed', 'error' => 'Failed to delete file.']);
    }

    public function register()
    {
        $firstname = trim((string) ($_POST['firstname'] ?? ''));
        $lastname = trim((string) ($_POST['lastname'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $contact = trim((string) ($_POST['contact'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($firstname === '' || $lastname === '' || $email === '' || $contact === '' || $username === '' || $password === '') {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'All registration fields are required.']);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Please enter a valid email address.']);
        }
        if (strlen($password) < 6) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Password must be at least 6 characters.']);
        }

        $check = $this->conn->fetchOne('SELECT id FROM users WHERE username = ? LIMIT 1', [$username]);
        if ($check) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Username already taken.']);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $res = $this->conn->execute(
            "INSERT INTO users (firstname, lastname, email, contact, username, password, avatar, type, date_added, date_updated) VALUES (?, ?, ?, ?, ?, ?, 'uploads/user_avatar.jpg', 0, datetime('now'), datetime('now'))",
            [$firstname, $lastname, $email, $contact, $username, $hash]
        );

        $newId = (int) $res['last_insert_id'];
        if ($newId > 0) {
            session_regenerate_id(true);
            $_SESSION['userdata'] = [
                'id' => $newId,
                'firstname' => $firstname,
                'lastname' => $lastname,
                'email' => $email,
                'contact' => $contact,
                'username' => $username,
                'avatar' => 'uploads/user_avatar.jpg',
                'type' => 0,
                'login_type' => 0,
            ];
            return $this->jsonResp(['status' => 'success']);
        }

        return $this->jsonResp(['status' => 'failed', 'msg' => 'Unable to create account.']);
    }

    public function update_account()
    {
        require_login(true);

        $userId = (int) $this->settings->userdata('id');
        $firstname = trim((string) ($_POST['firstname'] ?? ''));
        $lastname = trim((string) ($_POST['lastname'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $contact = trim((string) ($_POST['contact'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $cpassword = (string) ($_POST['cpassword'] ?? '');

        if ($firstname === '' || $lastname === '' || $email === '' || $contact === '' || $username === '') {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'All profile fields are required.']);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Please enter a valid email address.']);
        }

        $dup = $this->conn->fetchOne('SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1', [$username, $userId]);
        if ($dup) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Username already taken.']);
        }

        $fields = ['firstname = ?', 'lastname = ?', 'email = ?', 'contact = ?', 'username = ?', "date_updated = datetime('now')"];
        $params = [$firstname, $lastname, $email, $contact, $username];

        if ($password !== '') {
            if (strlen($password) < 6) {
                return $this->jsonResp(['status' => 'failed', 'msg' => 'New password must be at least 6 characters.']);
            }
            $userRow = $this->conn->fetchOne('SELECT password FROM users WHERE id = ? LIMIT 1', [$userId]);
            if (!$userRow || !password_verify($cpassword, (string) $userRow['password'])) {
                return $this->jsonResp(['status' => 'failed', 'msg' => 'Current Password is Incorrect']);
            }
            $fields[] = 'password = ?';
            $params[] = password_hash($password, PASSWORD_DEFAULT);
        }

        $params[] = $userId;
        $this->conn->execute('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?', $params);

        $this->settings->set_userdata('firstname', $firstname);
        $this->settings->set_userdata('lastname', $lastname);
        $this->settings->set_userdata('email', $email);
        $this->settings->set_userdata('contact', $contact);
        $this->settings->set_userdata('username', $username);

        return $this->jsonResp(['status' => 'success']);
    }

    public function book_room()
    {
        require_login(true);

        $userId = (int) $this->settings->userdata('id');
        $roomId = (int) ($_POST['room_id'] ?? 0);
        $dateIn = trim((string) ($_POST['date_in'] ?? ''));
        $dateOut = trim((string) ($_POST['date_out'] ?? ''));
        $rawAccomIds = $_POST['accom_id'] ?? [];

        if ($roomId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateIn) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOut)) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Valid room and check-in/check-out dates are required.']);
        }

        $dtIn = DateTimeImmutable::createFromFormat('Y-m-d', $dateIn);
        $dtOut = DateTimeImmutable::createFromFormat('Y-m-d', $dateOut);
        if (!$dtIn || !$dtOut || $dtOut <= $dtIn) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Check-out date must be after check-in date.']);
        }

        $today = new DateTimeImmutable('today');
        if ($dtIn < $today) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Check-in date cannot be in the past.']);
        }

        $room = $this->conn->fetchOne('SELECT id, price, status FROM room_list WHERE id = ? LIMIT 1', [$roomId]);
        if (!$room || (int) $room['status'] !== 1) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Selected room is unavailable.']);
        }

        $overlap = $this->conn->fetchOne(
            'SELECT id FROM bookings WHERE room_id = ? AND status IN (0, 1) AND date_in < ? AND date_out > ? LIMIT 1',
            [$roomId, $dateOut, $dateIn]
        );
        if ($overlap) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Room is already reserved for the selected dates. Please choose different dates.']);
        }

        $days = (int) $dtIn->diff($dtOut)->days;
        $roomRateSub = round((float) $room['price'] * $days, 2);

        $accomIds = [];
        if (is_array($rawAccomIds)) {
            foreach ($rawAccomIds as $aid) {
                $intId = (int) $aid;
                if ($intId > 0) {
                    $accomIds[$intId] = $intId;
                }
            }
        }
        $accomIds = array_values($accomIds);
        $accomSub = 0.0;
        if (!empty($accomIds)) {
            $placeholders = implode(',', array_fill(0, count($accomIds), '?'));
            $accomRows = $this->conn->fetchAll(
                "SELECT id, price FROM accommodations WHERE id IN ({$placeholders})",
                $accomIds
            );
            $validIds = [];
            foreach ($accomRows as $aRow) {
                $validIds[] = (int) $aRow['id'];
                $accomSub += (float) $aRow['price'];
            }
            $accomIds = $validIds;
        }
        $accomSub = round($accomSub, 2);
        $totalAmount = round($roomRateSub + $accomSub, 2);
        $accomStr = implode(',', $accomIds);

        $res = $this->conn->execute(
            "INSERT INTO bookings (user_id, room_id, date_in, date_out, accommodation_ids, room_rate_sub, accommodation_sub, total_amount, status, date_created, date_updated) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, datetime('now'), datetime('now'))",
            [$userId, $roomId, $dateIn, $dateOut, $accomStr, $roomRateSub, $accomSub, $totalAmount]
        );

        return $this->jsonResp(['status' => 'success', 'booking_id' => (int) $res['last_insert_id']]);
    }

    public function update_book_status()
    {
        require_login(true);

        $id = (int) ($_POST['id'] ?? 0);
        $status = isset($_POST['status']) ? (int) $_POST['status'] : -1;
        if ($id <= 0 || !in_array($status, [0, 1, 2, 3], true)) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Invalid booking ID or status.']);
        }

        if (is_admin_user()) {
            $res = $this->conn->execute(
                "UPDATE bookings SET status = ?, date_updated = datetime('now') WHERE id = ?",
                [$status, $id]
            );
            if ($res['changes'] > 0) {
                $this->settings->set_flashdata('success', 'Booking status successfully updated.');
                return $this->jsonResp(['status' => 'success']);
            }
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Booking not found.']);
        }

        // Regular users may only cancel their own active/pending booking
        if ($status !== 2) {
            http_response_code(403);
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Unauthorized status transition.']);
        }

        $userId = (int) $this->settings->userdata('id');
        $res = $this->conn->execute(
            "UPDATE bookings SET status = 2, date_updated = datetime('now') WHERE id = ? AND user_id = ? AND status IN (0, 1)",
            [$id, $userId]
        );
        if ($res['changes'] > 0) {
            return $this->jsonResp(['status' => 'success']);
        }

        return $this->jsonResp(['status' => 'failed', 'msg' => 'Unable to cancel booking.']);
    }

    public function delete_booking()
    {
        require_admin(true);

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Invalid booking ID.']);
        }

        $res = $this->conn->execute('DELETE FROM bookings WHERE id = ?', [$id]);
        if ($res['changes'] > 0) {
            $this->settings->set_flashdata('success', 'Booking successfully deleted.');
            return $this->jsonResp(['status' => 'success']);
        }

        return $this->jsonResp(['status' => 'failed', 'msg' => 'Booking not found.']);
    }

    public function save_inquiry()
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        if ($name === '' || $email === '' || $subject === '' || $message === '') {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'All inquiry fields are required.']);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Please enter a valid email address.']);
        }

        $this->conn->execute(
            "INSERT INTO inquiry (name, email, subject, message, status, date_created) VALUES (?, ?, ?, ?, 0, datetime('now'))",
            [$name, $email, $subject, $message]
        );

        return $this->jsonResp(['status' => 'success']);
    }

    public function delete_inquiry()
    {
        require_admin(true);

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            return $this->jsonResp(['status' => 'failed', 'msg' => 'Invalid inquiry ID.']);
        }

        $res = $this->conn->execute('DELETE FROM inquiry WHERE id = ?', [$id]);
        if ($res['changes'] > 0) {
            $this->settings->set_flashdata('success', 'Inquiry successfully deleted.');
            return $this->jsonResp(['status' => 'success']);
        }

        return $this->jsonResp(['status' => 'failed', 'msg' => 'Inquiry not found.']);
    }
}

$Master = new Master();
$action = isset($_GET['f']) ? strtolower((string) $_GET['f']) : 'none';
switch ($action) {
    case 'save_accommodation':
        echo $Master->save_accommodation();
        break;
    case 'delete_accommodation':
        echo $Master->delete_accommodation();
        break;
    case 'delete_p_img':
        echo $Master->delete_p_img();
        break;
    case 'save_room':
        echo $Master->save_room();
        break;
    case 'delete_room':
        echo $Master->delete_room();
        break;
    case 'register':
        echo $Master->register();
        break;
    case 'update_account':
        echo $Master->update_account();
        break;
    case 'book_room':
        echo $Master->book_room();
        break;
    case 'update_book_status':
        echo $Master->update_book_status();
        break;
    case 'delete_booking':
        echo $Master->delete_booking();
        break;
    case 'save_inquiry':
        echo $Master->save_inquiry();
        break;
    case 'delete_inquiry':
        echo $Master->delete_inquiry();
        break;
    default:
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'failed', 'msg' => 'Invalid action.']);
        break;
}
