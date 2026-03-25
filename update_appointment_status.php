<?php

require_once 'config.php';
session_start();

// Include PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php'; // Đảm bảo đã cài PHPMailer qua Composer

if (!isset($_SESSION['salon_id'])) {
    http_response_code(401);
    Database::sendJSON([
        'success' => false, 
        'error' => 'Unauthorized'
    ]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['appointment_id']) || !isset($data['status'])) {
    http_response_code(400);
    Database::sendJSON([
        'success' => false, 
        'error' => 'Missing required fields'
    ]);
    exit;
}

try {
    $conn = Database::getPDO();
    
    // Start transaction
    $conn->beginTransaction();
    
    // Get appointment details including customer_id, appointment_code, salon_name
    $stmt = $conn->prepare("
        SELECT id, customer_id, appointment_code, salon_name 
        FROM appointments 
        WHERE id = :appointment_id AND salon_id = :salon_id
    ");
    
    $stmt->execute([
        'appointment_id' => $data['appointment_id'],
        'salon_id' => $_SESSION['salon_id']
    ]);
    
    $appointment = $stmt->fetch();
    
    if (!$appointment) {
        throw new Exception('Not authorized to update this appointment');
    }
    
    // Update appointment status
    $updateQuery = "UPDATE appointments SET status = :status";
    $params = [
        'status' => $data['status'],
        'appointment_id' => $data['appointment_id']
    ];
    
    // Add payment amount if provided
    if (isset($data['payment_amount'])) {
        $updateQuery .= ", payment_amount = :payment_amount";
        $params['payment_amount'] = $data['payment_amount'];
    }
    
    // Add service_done if provided
    if (isset($data['service_done'])) {
        $updateQuery .= ", service_done = :service_done";
        $params['service_done'] = $data['service_done'];
    }
    
    if (isset($data['notes'])) {
        $updateQuery .= ", notes = :notes";
        $params['notes'] = $data['notes'];
    }
    
    $updateQuery .= " WHERE id = :appointment_id";
    
    $stmt = $conn->prepare($updateQuery);
    $stmt->execute($params);
    
    // Create a notification message
    $notificationMessage = '';
    $status = trim($data['status']); // Đảm bảo không có khoảng trắng thừa
    
    // Sử dụng switch để tạo thông báo
    switch($status) {
        case 'Đã xác nhận':
            $notificationMessage = "Có lịch đặt đã được xác nhận từ phía salon, vui lòng kiểm tra hệ thống";
            break;
        case 'Đã huỷ từ phía salon':
            $notificationMessage = "Có lịch đặt của bạn phía salon không thể nhận, vui lòng kiểm tra hệ thống";
            break;
        
        
    }
    
    // Chỉ thêm thông báo nếu có message
    if (!empty($notificationMessage)) {
        error_log("Creating notification for status: " . $status . " with message: " . $notificationMessage);
        
        $stmt = $conn->prepare("
            INSERT INTO customer_notifications (customer_id, message)
            VALUES (:customer_id, :message)
        ");
        
        $stmt->execute([
            'customer_id' => $appointment['customer_id'],
            'message' => $notificationMessage
        ]);
        
        if ($stmt->rowCount() == 0) {
            error_log("Failed to insert notification for customer ID: " . $appointment['customer_id']);
        }
    } else {
        error_log("No notification message for status: " . $status);
    }
    
    // Commit transaction
    $conn->commit();
    
    // Get customer email
    $customer_stmt = $conn->prepare("
        SELECT email 
        FROM customers 
        WHERE id = :customer_id
    ");
    $customer_stmt->execute(['customer_id' => $appointment['customer_id']]);
    $customer = $customer_stmt->fetch();
    $customer_email = $customer['email'];
    
    // Send email based on status
    if ($data['status'] == 'Đã xác nhận') {
        $subject = "Thông báo về lịch đặt";
        $body = "Xin chào, lịch đặt {$appointment['appointment_code']} của bạn tại {$appointment['salon_name']} đã được salon xác nhận. Chúc bạn có trải nghiệm làm đẹp tuyệt vời. Cảm ơn bạn đã đồng hành cùng TOCFIT. Trân trọng, TOCFIT team.";
        sendEmail($customer_email, $subject, $body);
    } elseif ($data['status'] == 'Đã huỷ từ phía salon') {
        $subject = "Thông báo về lịch đặt";
        $body = "Xin chào, rất tiếc lịch đặt {$appointment['appointment_code']} của bạn tại {$appointment['salon_name']} đã bị huỷ từ phía salon. Vui lòng kiểm tra hệ thống để xem lí do bị huỷ và đề nghị điều chỉnh từ salon(nếu có). Cảm ơn bạn đã đồng hành cùng TOCFIT. Trân trọng, TOCFIT team.";
        sendEmail($customer_email, $subject, $body);
    }
    
    // Send JSON response
    Database::sendJSON(['success' => true]);
    
} catch(Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
    }
    error_log("Database error: " . $e->getMessage());
    http_response_code(500);
    Database::sendJSON([
        'success' => false, 
        'error' => 'Database error',
        'message' => $e->getMessage()
    ]);
}

// Function to send email
function sendEmail($to, $subject, $body) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'tocfitvnketnoisalon@gmail.com'; // Email hệ thống TOCFIT
        $mail->Password = 'rhps qwkc ufuh vhnn'; // Thay bằng app password thực tế của bạn
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('tocfitvnketnoisalon@gmail.com', 'TOCFIT');
        $mail->addAddress($to);

        $mail->isHTML(false); // Gửi dưới dạng plain text
        $mail->CharSet = 'UTF-8';
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->send();
    } catch (Exception $e) {
        error_log("Could not send email: " . $mail->ErrorInfo);
    }
}

?>