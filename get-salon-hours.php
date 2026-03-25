<?php
require_once 'config.php';
$salon_id = $_GET['salon_id'];
$conn = Database::getConnection();

$sql = "SELECT open_hour, close_hour FROM salons WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $salon_id);
$stmt->execute();
$result = $stmt->get_result();

Database::sendJSON($result->fetch_assoc());
?>
