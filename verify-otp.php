<?php
 require_once 'config.php';
session_start(); 



// Tạo kết nối
$conn = Database::getConnection();



header('Content-Type: application/json');

// Lấy dữ liệu từ request
$data = json_decode(file_get_contents('php://input'), true);
$inputOtp = $data['otp'] ?? '';
$userData = $data['userData'] ?? null; // Thêm dữ liệu người dùng

// Kiểm tra OTP đã lưu trong session
if (!isset($_SESSION['otp']) || !isset($_SESSION['otp_expiry'])) {
   Database::sendJSON(['success' => false, 'message' => 'OTP chưa được tạo hoặc đã hết hạn']);
   exit;
}

$savedOtp = $_SESSION['otp'];
$otpExpiry = $_SESSION['otp_expiry'];

// Kiểm tra thời gian hết hạn OTP
$currentTime = time();
if ($currentTime > $otpExpiry) {
   unset($_SESSION['otp']);
   unset($_SESSION['otp_expiry']);
   Database::sendJSON(['success' => false, 'message' => 'OTP đã hết hạn']);
   exit;
}

// So sánh OTP
if ($savedOtp == $inputOtp) {
   // Xác thực OTP thành công, tiến hành lưu thông tin user
   if ($userData) {
       // Hash password trước khi lưu
       $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);
       
       // Prepare statement để tránh SQL injection
       $stmt = $conn->prepare("INSERT INTO customers (name, email, phone, password) VALUES (?, ?, ?, ?)");
       $stmt->bind_param("ssss", 
           $userData['fullname'],
           $userData['email'], 
           $userData['phone'],
           $hashedPassword
       );

       // Thực thi câu lệnh
       if ($stmt->execute()) {
           unset($_SESSION['otp']);
           unset($_SESSION['otp_expiry']);
           Database::sendJSON(['success' => true, 'message' => 'Đăng ký thành công']);
       } else {
           Database::sendJSON(['success' => false, 'message' => 'Lỗi khi lưu dữ liệu: ' . $stmt->error]);
       }

       $stmt->close();
   } else {
       Database::sendJSON(['success' => false, 'message' => 'Thiếu thông tin đăng ký']);
   }
} else {
   Database::sendJSON(['success' => false, 'message' => 'OTP không chính xác']);
}

// Đóng kết nối
$conn->close();
?>