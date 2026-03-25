<?php
require_once 'config.php';

// Tạo kết nối
$conn = Database::getConnection();



// Đặt header để trả về JSON
header('Content-Type: application/json');

// Lấy dữ liệu từ request
$data = json_decode(file_get_contents('php://input'), true);
$email = $data['email'];

// Chuẩn bị câu query kiểm tra email
$stmt = $conn->prepare("SELECT email FROM customers WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

// Trả về kết quả
Database::sendJSON(['exists' => $result->num_rows > 0]);

// Đóng kết nối
$stmt->close();
$conn->close();
?>