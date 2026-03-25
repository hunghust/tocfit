<?php
require_once 'config.php';
// get_salon_services.php
header('Content-Type: application/json');

try {
    if (!isset($_GET['salon_id'])) {
        throw new Exception('Salon ID is required');
    }

    $salon_id = $_GET['salon_id'];
    
    $conn = Database::getConnection();
    
    
    
    $sql = "SELECT id, name FROM servicelist WHERE service_salon_id = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        throw new Exception("SQL Prepare Failed: " . $conn->error);
    }
    
    $stmt->bind_param('i', $salon_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Execute Failed: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $services = [];
    
    while ($row = $result->fetch_assoc()) {
        $services[] = $row;
    }
    
    Database::sendJSON($services);

} catch (Exception $e) {
    http_response_code(400);
    Database::sendJSON([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}
?>