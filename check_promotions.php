<?php
require_once 'config.php';

header('Access-Control-Allow-Origin: *');

try {
    // Kết nối database thông qua config.php
    $pdo = Database::getPDO();
    
    // Kiểm tra có salon nào có khuyến mãi không
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM salons WHERE discount IS NOT NULL AND discount != '' AND discount != '0'");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    Database::sendJSON([
        'hasPromotions' => $result['count'] > 0
    ]);
    
} catch (Exception $e) {
    Database::sendJSON([
        'hasPromotions' => false,
        'error' => $e->getMessage()
    ]);
}
?>