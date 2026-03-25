<?php
require_once 'config.php';

// Tạo kết nối
$conn = Database::getConnection();



// Lấy salon_id từ tham số URL
if (isset($_GET['salon_id'])) {
    $salon_id = $_GET['salon_id'];

    // Truy vấn để lấy giờ mở cửa và giờ đóng cửa của salon
    $sql = "SELECT open_hour, close_hour FROM salons WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $salon_id);
    $stmt->execute();
    $result = $stmt->get_result();

    // Kiểm tra và trả dữ liệu về
    if ($result->num_rows > 0) {
        // Lấy dữ liệu
        $row = $result->fetch_assoc();
        $open_hour = $row['open_hour'];
        $close_hour = $row['close_hour'];

        // Đóng kết nối
        $stmt->close();
        $conn->close();

        // Trả dữ liệu dưới dạng JSON
        Database::sendJSON([
            'open_hour' => $open_hour,
            'close_hour' => $close_hour
        ]);
    } else {
        // Không tìm thấy salon với salon_id này
        Database::sendJSON(['error' => 'Salon không tồn tại']);
    }
} else {
    // Nếu không có salon_id
    Database::sendJSON(['error' => 'Không có salon_id']);
}
?>
