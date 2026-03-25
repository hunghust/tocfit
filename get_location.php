<?php
require_once 'config.php';

try {
    $pdo = Database::getPDO();
    
    $type = $_GET['type'];
    
    if ($type == 'province') {
        $stmt = $pdo->query("SELECT * FROM provinces");
        Database::sendJSON($stmt->fetchAll());
    } elseif ($type == 'district') {
        $province_id = $_GET['province_id'];
        $stmt = $pdo->prepare("SELECT * FROM districts WHERE province_id = ?");
        $stmt->execute([$province_id]);
        Database::sendJSON($stmt->fetchAll());
    }
} catch (PDOException $e) {
    Database::sendJSON(['error' => 'Connection failed: ' . $e->getMessage()]);
}
?>