<?php
require_once 'config.php';

try {
    // Lấy kết nối PDO từ class Database
    $conn = Database::getPDO();
    
    // Kiểm tra salon_id được gửi lên
    if (!isset($_GET['salon_id'])) {
        http_response_code(400);
        Database::sendJSON([
            'error' => 'Thiếu salon_id'
        ]);
        exit;
    }

    $salon_id = filter_var($_GET['salon_id'], FILTER_SANITIZE_NUMBER_INT);

    // Chuẩn bị và thực thi truy vấn
    $stmt = $conn->prepare("SELECT image_url FROM salons WHERE id = :salon_id");
    $stmt->bindParam(':salon_id', $salon_id, PDO::PARAM_INT);
    $stmt->execute();

    // Lấy kết quả
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        // Giải mã JSON từ trường image_url
        $images = json_decode($result['image_url'], true);
        if (json_last_error() === JSON_ERROR_NONE) {
            Database::sendJSON([
                'status' => 'success',
                'images' => $images
            ]);
        } else {
            throw new Exception('Lỗi khi giải mã JSON');
        }
    } else {
        http_response_code(404);
        Database::sendJSON([
            'error' => 'Không tìm thấy salon'
        ]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    Database::sendJSON([
        'error' => 'Không thể kết nối đến database: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    Database::sendJSON([
        'error' => 'Lỗi server: ' . $e->getMessage()
    ]);
}

// Đóng kết nối
$conn = null;
?>