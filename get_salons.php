<?php
require_once 'config.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

try {
    // Connect to database thông qua config.php
    $pdo = Database::getPDO();
    
    // Get salon data for specific IDs in order
    $salon_ids = [1, 4, 5, 3];
    $placeholders = str_repeat('?,', count($salon_ids) - 1) . '?';
    
    $sql = "SELECT id, name, address, opening_hours, salon_intro, image_article1 
            FROM salons 
            WHERE id IN ($placeholders) 
            ORDER BY FIELD(id, " . implode(',', $salon_ids) . ")";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($salon_ids);
    $salons = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Check if we got any results
    if (empty($salons)) {
        Database::sendJSON([
            'success' => false,
            'message' => 'Không tìm thấy salon nào',
            'salons' => []
        ]);
        exit;
    }
    
    // Validate required fields for each salon
    foreach ($salons as $index => $salon) {
        // Check if required fields exist
        $required_fields = ['name', 'address', 'opening_hours', 'salon_intro', 'image_article1'];
        
        foreach ($required_fields as $field) {
            if (empty($salon[$field])) {
                $salons[$index][$field] = 'Đang cập nhật...';
            }
        }
        
        // Validate image URL
        if (!filter_var($salon['image_article1'], FILTER_VALIDATE_URL)) {
            $salons[$index]['image_article1'] = 'images/default-salon.jpg';
        }
    }
    
    // Return success response
    Database::sendJSON([
        'success' => true,
        'message' => 'Dữ liệu salon đã được tải thành công',
        'salons' => $salons,
        'total' => count($salons)
    ]);
    
} catch (PDOException $e) {
    // Database connection error
    Database::sendJSON([
        'success' => false,
        'message' => 'Lỗi kết nối cơ sở dữ liệu: ' . $e->getMessage(),
        'salons' => []
    ]);
    
} catch (Exception $e) {
    // General error
    Database::sendJSON([
        'success' => false,
        'message' => 'Lỗi hệ thống: ' . $e->getMessage(),
        'salons' => []
    ]);
}
?>