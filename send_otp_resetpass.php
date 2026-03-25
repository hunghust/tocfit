<?php
require_once 'config.php';
session_start();

require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

// Nhận email từ POST request
$email = isset($_POST['email']) ? $_POST['email'] : '';

// Kiểm tra email hợp lệ
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    Database::sendJSON(['success' => false, 'message' => 'Email không hợp lệ']);
    exit;
}

// Tạo mã OTP ngẫu nhiên
$otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

// Lưu OTP vào session
$_SESSION['otp'] = $otp;
$_SESSION['otp_expiry'] = time() + 300; // OTP có hiệu lực trong 5 phút

// Khởi tạo PHPMailer
$mail = new PHPMailer(true);

try {
    // Lấy SMTP config từ env variables
    $smtpConfig = Database::getSMTPConfig();
    
    // Cấu hình SMTP
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $smtpConfig['username'];
    $mail->Password = $smtpConfig['password'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';

    // Cấu hình email
    $mail->setFrom($smtpConfig['username'], 'TOCFIT');
    $mail->addAddress($email);

    // Nội dung email
    $mail->isHTML(true);
    $mail->Subject = 'Mã OTP xác thực từ TOCFIT';
    $mail->Body = "
        <div style='font-family: Arial, sans-serif; padding: 20px;'>
            <h2 style='color: #333;'>Xác thực tài khoản TOCFIT</h2>
            <p>Xin chào,</p>
            <p>Mã OTP của bạn là: <strong style='font-size: 18px; color: #4CAF50;'>{$otp}</strong></p>
            <p>Vui lòng sử dụng mã này để xác thực việc cấp lại mật khẩu. Mã có hiệu lực trong 5 phút.</p>
            <p>Nếu bạn không yêu cầu mã này, vui lòng bỏ qua email này.</p>
            <p>Trân trọng,<br>TOCFIT Team</p>
        </div>
    ";

    // Gửi email
    $mail->send();

    // Phản hồi thành công
    Database::sendJSON([
        'success' => true,
        'message' => 'OTP đã được gửi thành công'
    ]);

} catch (Exception $e) {
    // Phản hồi lỗi
    Database::sendJSON([
        'success' => false,
        'message' => 'Lỗi khi gửi email: ' . $mail->ErrorInfo
    ]);
}
?>