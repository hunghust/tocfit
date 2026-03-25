<?php
require_once 'config.php';
session_start();

require 'vendor/autoload.php'; // Tải PHPMailer qua Composer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$email = $data['email'] ?? ''; // Lấy email từ POST request

// Kiểm tra email hợp lệ
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    Database::sendJSON(['success' => false, 'message' => 'Email không hợp lệ']);
    exit;
}

// Tạo mã OTP ngẫu nhiên
$otp = random_int(100000, 999999);

// Lưu OTP vào session
$_SESSION['otp'] = $otp;
$_SESSION['otp_expiry'] = time() + 300; // OTP có hiệu lực trong 5 phút (300 giây)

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

    // Người gửi và người nhận
    $mail->setFrom($smtpConfig['username'], 'TOCFIT');
    $mail->addAddress($email);

   // Nội dung email
$mail->isHTML(true);
$mail->Subject = 'Mã OTP xác thực từ TOCFIT';  // Thay đổi subject
$mail->CharSet = 'UTF-8';  // Thêm dòng này để hỗ trợ tiếng Việt
$mail->Body = "
    <div style='font-family: Arial, sans-serif; padding: 20px;'>
        <h2 style='color: #333;'>Xác thực tài khoản TOCFIT</h2>
        <p>Xin chào,</p>
        <p>Mã OTP của bạn là: <strong style='font-size: 18px; color: #4CAF50;'>{$otp}</strong></p>
        <p>Vui lòng sử dụng mã này để hoàn tất đăng ký. Mã có hiệu lực trong 5 phút.</p>
        <p>Nếu bạn không yêu cầu mã này, vui lòng bỏ qua email này.</p>
        <p>Trân trọng,<br>TOCFIT Team</p>
    </div>
";

    // Gửi email
    $mail->send();

    // Phản hồi cho client
    Database::sendJSON(['success' => true, 'message' => 'OTP đã được gửi thành công']);
} catch (Exception $e) {
    // Nếu có lỗi, gửi phản hồi lỗi về client
    Database::sendJSON(['success' => false, 'message' => 'Lỗi khi gửi email: ' . $mail->ErrorInfo]);
}
?>
