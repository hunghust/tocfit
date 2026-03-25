<?php
require_once 'config.php';
session_start();
$conn = Database::getConnection();

if (!isset($_SESSION['customer_id'])) {
    Database::sendJSON(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $customerId = $_SESSION['customer_id'];
    
    // Fetch payment details
    $query = "SELECT appointment_code, service_done, payment_amount FROM appointments 
              WHERE id = ? AND customer_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $id, $customerId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        Database::sendJSON(['status' => 'success', 'data' => $data]);
    } else {
        Database::sendJSON(['status' => 'error', 'message' => 'Appointment not found']);
    }
} else {
    Database::sendJSON(['status' => 'error', 'message' => 'Invalid request']);
}
?>