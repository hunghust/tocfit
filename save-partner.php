
<?php
require_once 'config.php';
session_start();
header('Content-Type: application/json');

// Kết nối database
$conn = Database::getConnection();



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $salonName = $conn->real_escape_string($_POST['salonName']);
    $address = $conn->real_escape_string($_POST['address']);
    $phone = $conn->real_escape_string($_POST['phone']);
    
    $sql = "INSERT INTO salon_register_partner (name, address, phone) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $salonName, $address, $phone);
    
    $response = ['success' => $stmt->execute()];
    Database::sendJSON($response);
    
    $stmt->close();
    $conn->close();
}