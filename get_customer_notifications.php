<?php
require_once 'config.php';
session_start();

try {
    $conn = Database::getConnection();

    if (!isset($_SESSION['customer_id'])) {
        Database::sendJSON(['error' => 'Unauthorized']);
        exit;
    }

    $customer_id = $_SESSION['customer_id'];
    $sql = "SELECT * FROM customer_notifications WHERE customer_id = ? ORDER BY created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $notifications = $result->fetch_all(MYSQLI_ASSOC);

    Database::sendJSON($notifications);
    
} catch (Exception $e) {
    http_response_code(500);
    Database::sendJSON([
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>