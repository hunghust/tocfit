<?php
require_once 'config.php';
header('Content-Type: application/json');

try {
    // Parse JSON input
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['id']) || !isset($data['date']) || !isset($data['time']) || !isset($data['service'])) {
        throw new Exception('Missing required fields');
    }
    
    $id = $data['id'];
    $new_date = $data['date'];
    $new_time = $data['time'];
    $new_service = $data['service'];
    
    $conn = Database::getConnection();
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // First get the salon_id for this appointment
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
    
    // Update appointment
    $sql = "UPDATE appointments SET appointment_date = ?, appointment_time = ?, service = ?, status = 'Đã thay đổi lịch, chờ xác nhận' WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('sssi', $new_date, $new_time, $new_service, $id);
    $stmt->execute();
    
    // Insert notification for salon
    $message = "Có khách hàng đã đổi lịch đặt, vui lòng kiểm tra hệ thống";
    $sql = "INSERT INTO salon_notifications (salon_id, message) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('is', $salon_id, $message);
    $stmt->execute();
    
    // Send email notification to salon
    $to = $salon_email;
    $subject = "Thông báo";
    $email_message = "Xin chào,\n\nCó khách hàng đã điều chỉnh lịch đặt tại salon, vui lòng kiểm tra hệ thống để xác nhận/huỷ lịch đặt.\n\nTrân trọng,\nTOCFIT team";
    
    // Send email using PHPMailer
    require 'vendor/autoload.php'; // Make sure PHPMailer is installed via Composer
    
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'tocfitvnketnoisalon@gmail.com'; // Your Gmail address
        $mail->Password = 'rhps qwkc ufuh vhnn'; // Your Gmail App Password
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;
        
        // Set UTF-8 encoding for proper Vietnamese character display
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        
        // Recipients
        $mail->setFrom('tocfitvnketnoisalon@gmail.com', 'TOCFIT');
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML(true); // Set to HTML format for better Vietnamese display
        $mail->Subject = $subject;
        $mail->Body = nl2br($email_message); // Convert newlines to <br> for HTML
        $mail->AltBody = $email_message; // Plain text alternative
        
        $mail->send();
    } catch (Exception $e) {
        // Log email send error but continue with the transaction
        error_log("Email Error: " . $mail->ErrorInfo);
    }
    
    // Commit transaction
    $conn->commit();
    
    Database::sendJSON([
        'status' => 'success',
        'message' => 'Appointment rescheduled successfully'
    ]);
    
} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
    }
    
    http_response_code(400);
    Database::sendJSON([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
    
    error_log("Reschedule Error: " . $e->getMessage());
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}
?>