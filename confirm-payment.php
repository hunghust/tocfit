<?php
require_once 'config.php';
session_start();
$conn = Database::getConnection();

if (!isset($_SESSION['customer_id'])) {
    Database::sendJSON(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (isset($data['id'])) {
    $id = intval($data['id']);
    $customerId = $_SESSION['customer_id'];
    
    // Get the salon ID for this appointment
    $query = "SELECT salon_id FROM appointments WHERE id = ? AND customer_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $id, $customerId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $appointment = $result->fetch_assoc();
        $salonId = $appointment['salon_id'];
        
        // Update appointment status
        $updateQuery = "UPDATE appointments SET status = 'Đã xác nhận thanh toán' 
                      WHERE id = ? AND customer_id = ?";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param("ii", $id, $customerId);
        $updateStmt->execute();
        
        if ($updateStmt->affected_rows > 0) {
            // Create notification for salon
            $salonMessage = "Lịch đặt đã được xác nhận thanh toán, vui lòng kiểm tra hệ thống";
            $notifySalonQuery = "INSERT INTO salon_notifications (salon_id, message) VALUES (?, ?)";
            $notifySalonStmt = $conn->prepare($notifySalonQuery);
            $notifySalonStmt->bind_param("is", $salonId, $salonMessage);
            $notifySalonStmt->execute();
            
            // Create notification for customer
            $customerMessage = "Lịch đặt của bạn đã được xác nhận thanh toán, vui lòng kiểm tra hệ thống";
            $notifyCustomerQuery = "INSERT INTO customer_notifications (customer_id, message) VALUES (?, ?)";
            $notifyCustomerStmt = $conn->prepare($notifyCustomerQuery);
            $notifyCustomerStmt->bind_param("is", $customerId, $customerMessage);
            $notifyCustomerStmt->execute();
            
            Database::sendJSON(['status' => 'success']);
        } else {
            Database::sendJSON(['status' => 'error', 'message' => 'Failed to update appointment']);
        }
    } else {
        Database::sendJSON(['status' => 'error', 'message' => 'Appointment not found']);
    }
} else {
    Database::sendJSON(['status' => 'error', 'message' => 'Invalid request']);
}
?>