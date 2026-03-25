<?php
require_once 'config.php';
session_start();
header('Content-Type: application/json');

// Kết nối database
$conn = Database::getConnection();



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $conn->real_escape_string($_POST['email']);
    $verificationCode = $conn->real_escape_string($_POST['verificationCode']);
    
    $sql = "SELECT * FROM salons WHERE email = ? AND verification_code = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $email, $verificationCode);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $salon = $result->fetch_assoc();
        
        // Kiểm tra xem salon đã có mật khẩu chưa
        if (!empty($salon['password'])) {
            Database::sendJSON([
                'success' => false,
                'message' => 'Tài khoản của bạn đã được tạo trước đó, vui lòng kiểm tra lại',
                'hasPassword' => true
            ]);
        } else {
            $_SESSION['salon_id'] = $salon['id'];
            $_SESSION['salon_email'] = $email;
            Database::sendJSON(['success' => true, 'hasPassword' => false]);
        }
    } else {
        Database::sendJSON([
            'success' => false, 
            'message' => 'Thông tin không chính xác',
            'hasPassword' => false
        ]);
    }
    
    $stmt->close();
    $conn->close();
}