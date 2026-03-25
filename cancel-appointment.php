<?php
require_once 'config.php';
// Add PHPMailer library
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Make sure you have PHPMailer installed via composer or include the files manually
require 'vendor/autoload.php'; // Path to PHPMailer autoload

header('Content-Type: application/json');
try {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'];
    
    $conn = Database::getConnection();
    
    // Get the salon_id and email for this appointment
    $stmt = $conn->prepare("SELECT salon_id FROM appointments WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $appointment = $result->fetch_assoc();
    $salon_id = $appointment['salon_id'];
    
    // Get salon email
    $stmt = $conn->prepare("SELECT email FROM salons WHERE id = ?");
    $stmt->bind_param('i', $salon_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $salon = $result->fetch_assoc();
    $salon_email = $salon['email'];
    
    // Start transaction
    $conn->begin_transaction();
    
    // Update appointment status
    $sql = "UPDATE appointments SET status = 'Đã huỷ từ phía khách hàng' WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    
    // Insert notification for salon
    $message = "Có khách hàng đã huỷ lịch đặt, vui lòng kiểm tra hệ thống";
    $sql = "INSERT INTO salon_notifications (salon_id, message) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('is', $salon_id, $message);
    $stmt->execute();
    
    // Send email notification to salon
    $mail = new PHPMailer(true);
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'tocfitvnketnoisalon@gmail.com'; // Your Gmail address
        $mail->Password = 'rhps qwkc ufuh vhnn'; // Your Gmail App Password
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8'; // Set character encoding for Vietnamese with accents
        
        // Recipients
        $mail->setFrom('tocfitvnketnoisalon@gmail.com', 'TOCFIT');
        $mail->addAddress($salon_email);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Thông báo';
        $mail->Body = 'Xin chào, có khách hàng đã huỷ lịch đặt tại salon, vui lòng kiểm tra hệ thống. <br><br>Trân trọng,<br>TOCFIT team.';
        $mail->AltBody = 'Xin chào, có khách hàng đã huỷ lịch đặt tại salon, vui lòng kiểm tra hệ thống. Trân trọng, TOCFIT team.';
        
        $mail->send();
    } catch (Exception $e) {
        // Log email sending error but don't stop the process
        error_log('Email could not be sent. Mailer Error: ' . $mail->ErrorInfo);
    }
    
    // Commit transaction
    $conn->commit();
    
    Database::sendJSON(['status' => 'success']);
    
} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
    }
    http_response_code(400);
    Database::sendJSON([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}
?>