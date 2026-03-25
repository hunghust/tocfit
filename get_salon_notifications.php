<?php
require_once 'config.php';
session_start();

try {
    $conn = Database::getConnection();

    if (!isset($_SESSION['salon_id'])) {
        Database::sendJSON(['error' => 'Unauthorized']);
        exit;
    }

    $salon_id = $_SESSION['salon_id'];
    $sql = "SELECT * FROM salon_notifications WHERE salon_id = ? ORDER BY created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $salon_id);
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