<?php
require_once 'config.php';
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedOtp = $_POST['otp'];
    $email = $_POST['email'];

    // Kiểm tra xem OTP có tồn tại trong session không
    if (!isset($_SESSION['otp']) || !isset($_SESSION['otp_expiry'])) {
        Database::sendJSON(['success' => false, 'message' => 'OTP không tồn tại']);
        exit;
    }

    // Kiểm tra thời gian hiệu lực của OTP
    if (time() > $_SESSION['otp_expiry']) {
        unset($_SESSION['otp']);
        unset($_SESSION['otp_expiry']);
        Database::sendJSON(['success' => false, 'message' => 'OTP đã hết hạn']);
        exit;
    }

    // Kiểm tra OTP có đúng không
    if ($submittedOtp == $_SESSION['otp']) {
        // Xóa OTP khỏi session sau khi xác thực thành công
        unset($_SESSION['otp']);
        unset($_SESSION['otp_expiry']);
        Database::sendJSON(['success' => true, 'message' => 'Xác thực OTP thành công']);
    } else {
        Database::sendJSON(['success' => false, 'message' => 'OTP không chính xác']);
    }
}