<?php
require_once 'config.php';
session_start();
$conn = Database::getConnection();

if (!isset($_SESSION['salon_id']) || !isset($_POST['notification_id'])) {
    Database::sendJSON(['error' => 'Unauthorized']);
    exit;
}

$notification_id = $_POST['notification_id'];
$salon_id = $_SESSION['salon_id'];

$sql = "UPDATE salon_notifications SET is_read = TRUE 
        WHERE id = ? AND salon_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $notification_id, $salon_id);
$stmt->execute();

Database::sendJSON(['success' => true]);