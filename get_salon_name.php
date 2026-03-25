<?php
require_once 'config.php';

// Tạo kết nối
$conn = Database::getConnection();



// Lấy salon_id từ tham số GET
$salon_id = isset($_GET['salon_id']) ? intval($_GET['salon_id']) : 0;

if ($salon_id > 0) {
    // Truy vấn để lấy tên salon
    $sql = "SELECT name FROM salons WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $salon_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Lấy dữ liệu
        $row = $result->fetch_assoc();
        $response = [
            'name' => $row['name']
        ];
    } else {
        $response = ['error' => 'Salon không tồn tại.'];
    }

    $stmt->close();
} else {
    $response = ['error' => 'ID salon không hợp lệ.'];
}

// Đóng kết nối
$conn->close();

// Trả về dữ liệu dưới dạng JSON
header('Content-Type: application/json');
Database::sendJSON($response);
?>