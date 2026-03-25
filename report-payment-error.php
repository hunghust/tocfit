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
    
    // Update appointment status
    $query = "UPDATE appointments SET status = 'Khách hàng báo lỗi về thông tin thanh toán' 
              WHERE id = ? AND customer_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $id, $customerId);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        Database::sendJSON(['status' => 'success']);
    } else {
        Database::sendJSON(['status' => 'error', 'message' => 'Failed to update appointment']);
    }
} else {
    Database::sendJSON(['status' => 'error', 'message' => 'Invalid request']);
}
?>