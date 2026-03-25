<?php
require_once 'config.php';
session_start();
header('Content-Type: application/json');

// Kết nối database
$conn = Database::getConnection();



if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['salon_id'])) {
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $salonId = $_SESSION['salon_id'];
    
    $sql = "UPDATE salons SET password = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $password, $salonId);
    
    if ($stmt->execute()) {
        unset($_SESSION['salon_id']);
        Database::sendJSON(['success' => true, 'message' => 'Cập nhật mật khẩu thành công']);
    } else {
        Database::sendJSON(['success' => false, 'message' => 'Lỗi khi cập nhật mật khẩu']);
    }
    
    $stmt->close();
    $conn->close();
}