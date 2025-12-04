<?php
// view/update_profile.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../config/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$email = trim($_POST['email'] ?? '');
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : null;
$address = isset($_POST['address']) ? trim($_POST['address']) : null;

try {
    // Lấy danh sách cột hiện có
    $cols = $pdo->query("SHOW COLUMNS FROM `users`")->fetchAll(PDO::FETCH_COLUMN, 0);
    $existing = is_array($cols) ? $cols : [];

    // Bắt buộc có email
    $updates = [];
    $params = [];

    $updates[] = "email = ?";
    $params[] = $email;

    if (in_array('phone', $existing, true) && $phone !== null) {
        $updates[] = "phone = ?";
        $params[] = $phone;
    }

    if (in_array('address', $existing, true) && $address !== null) {
        $updates[] = "address = ?";
        $params[] = $address;
    }

    $params[] = $user_id;

    $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    header('Location: profile.php?updated=1');
    exit;

} catch (Exception $e) {
    error_log("Update profile error: " . $e->getMessage());
    $_SESSION['flash_error'] = 'Cập nhật thất bại. Vui lòng thử lại.';
    header('Location: profile.php');
    exit;
}
