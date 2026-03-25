<?php
require_once 'config.php';
session_start();
$conn = Database::getConnection();

if (!isset($_SESSION['customer_id']) || !isset($_POST['notification_id'])) {
    Database::sendJSON(['error' => 'Unauthorized']);
    exit;
}

$notification_id = $_POST['notification_id'];
$customer_id = $_SESSION['customer_id'];

$sql = "UPDATE customer_notifications SET is_read = TRUE 
        WHERE id = ? AND customer_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $notification_id, $customer_id);
$stmt->execute();

Database::sendJSON(['success' => true]);