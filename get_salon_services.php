<?php
require_once 'config.php';
header('Content-Type: application/json');



// Database connection
try {
   
    $pdo = Database::getPDO();
} catch (PDOException $e) {
    Database::sendJSON(['error' => 'Connection failed: ' . $e->getMessage()]);
    exit;
}

// Get salon ID from request
$salon_id = $_GET['salon_id'] ?? '';

if (!empty($salon_id)) {
    try {
        // Sửa lại câu truy vấn để sử dụng đúng tên trường khoá ngoại
      $stmt = $pdo->prepare(
    "SELECT id, name, duration 
     FROM servicelist
     WHERE service_salon_id = :salon_id"
);
        $stmt->execute(['salon_id' => $salon_id]);
        $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($services)) {
            Database::sendJSON(['error' => 'No services found for this salon']);
        } else {
            Database::sendJSON(['services' => $services]);
        }
    } catch (PDOException $e) {
        Database::sendJSON(['error' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    Database::sendJSON(['error' => 'Salon ID is required']);
}