<?php
require_once 'config.php';
header('Content-Type: application/json');



try {
    $pdo = Database::getPDO();
   
} catch(PDOException $e) {
    Database::sendJSON(['success' => false, 'message' => 'Lỗi kết nối database']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$email = $input['email'] ?? '';
$newPassword = $input['password'] ?? '';

// Validate input
if (empty($email) || empty($newPassword)) {
    Database::sendJSON(['success' => false, 'message' => 'Thiếu thông tin cần thiết']);
    exit;
}

if (strlen($newPassword) < 6) {
    Database::sendJSON(['success' => false, 'message' => 'Mật khẩu phải có ít nhất 6 ký tự']);
    exit;
}

try {
    // Hash the new password
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    
    // Update password in database
    $stmt = $pdo->prepare("UPDATE customers SET password = ? WHERE email = ?");
    $result = $stmt->execute([$hashedPassword, $email]);
    
    if ($result && $stmt->rowCount() > 0) {
        Database::sendJSON(['success' => true, 'message' => 'Cập nhật mật khẩu thành công']);
    } else {
        Database::sendJSON(['success' => false, 'message' => 'Không thể cập nhật mật khẩu']);
    }
} catch(PDOException $e) {
    Database::sendJSON(['success' => false, 'message' => 'Lỗi cập nhật mật khẩu']);
}
?>