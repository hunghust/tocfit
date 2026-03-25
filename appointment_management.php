<?php
// Kết nối đến cơ sở dữ liệu
require_once 'config.php';
$conn = Database::getConnection();


// Function để tạo mã đặt lịch ngẫu nhiên
function generateAppointmentCode() {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

// Lấy dữ liệu từ biểu mẫu
$customer_id = $_POST['customer_id'];
$services = isset($_POST['selected_services']) ? json_decode($_POST['selected_services'], true) : [];
$appointment_date = $_POST['appointment-date'];
$appointment_time = $_POST['appointment-time'];
$salon_id = $_POST['salon_id'];
$extra_request = isset($_POST['extra_request']) ? $_POST['extra_request'] : '';

// Tạo mã đặt lịch ngẫu nhiên và kiểm tra tính duy nhất
do {
    $appointment_code = generateAppointmentCode();
    $check_code = "SELECT COUNT(*) as count FROM appointments WHERE appointment_code = ?";
    $stmt_check = $conn->prepare($check_code);
    $stmt_check->bind_param("s", $appointment_code);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $count = $result_check->fetch_assoc()['count'];
    $stmt_check->close();
} while ($count > 0);

// Lấy tên các dịch vụ từ bảng servicelist dựa trên ID
$service_names = [];
foreach ($services as $service) {
    $service_id = $service['id'];
    $sql_service_name = "SELECT name FROM servicelist WHERE id = ?";
    $stmt_service_name = $conn->prepare($sql_service_name);
    $stmt_service_name->bind_param("i", $service_id);
    $stmt_service_name->execute();
    $result_service_name = $stmt_service_name->get_result();
    
    if ($result_service_name->num_rows > 0) {
        $row = $result_service_name->fetch_assoc();
        $service_names[] = $row['name'];
    }
    $stmt_service_name->close();
}

// Kiểm tra và gộp tên dịch vụ
$services_str = !empty($service_names) ? implode("\n", $service_names) : '';

// Lấy tên salon từ bảng salons
$sql_salon = "SELECT name, email FROM salons WHERE id = ?";
$stmt_salon = $conn->prepare($sql_salon);
$stmt_salon->bind_param("i", $salon_id);
$stmt_salon->execute();
$result_salon = $stmt_salon->get_result();
$salon_data = $result_salon->fetch_assoc();
$salon_name = $salon_data['name'];
$salon_email = $salon_data['email']; // Lấy thêm email của salon
$stmt_salon->close();

// Trạng thái mặc định
$status = "Chờ xác nhận";

// Thêm lịch hẹn vào cơ sở dữ liệu với status và appointment_code
$sql_appointment = "INSERT INTO appointments (customer_id, salon_id, salon_name, service, appointment_date, appointment_time, status, appointment_code, extra_require) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt_appointment = $conn->prepare($sql_appointment);
$stmt_appointment->bind_param("iisssssss", $customer_id, $salon_id, $salon_name, $services_str, $appointment_date, $appointment_time, $status, $appointment_code, $extra_request);
$stmt_appointment->execute();
$stmt_appointment->close();

// Thêm thông báo mới cho salon
$notification_message = "Có lịch đặt mới tại salon, vui lòng kiểm tra hệ thống";
$sql_notification = "INSERT INTO salon_notifications (salon_id, message) VALUES (?, ?)";
$stmt_notification = $conn->prepare($sql_notification);
$stmt_notification->bind_param("is", $salon_id, $notification_message);
$stmt_notification->execute();
$stmt_notification->close();

// Thêm vào sau đoạn thêm thông báo cho salon và trước khi đóng kết nối

// Thêm PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // Đảm bảo đã cài đặt PHPMailer qua Composer

// Gửi email thông báo đến salon
$mail = new PHPMailer(true);
try {
    // Cài đặt SMTP
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'tocfitvnketnoisalon@gmail.com'; // Email hệ thống TOCFIT
    $mail->Password = 'rhps qwkc ufuh vhnn'; // App password của Gmail
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    // Người gửi và người nhận
    $mail->setFrom('tocfitvnketnoisalon@gmail.com', 'TOCFIT');
    $mail->addAddress($salon_email, $salon_name);

    // Nội dung email
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
    $mail->Subject = 'Thông báo';
    $mail->Body = 'Xin chào, bạn có lịch đặt mới tại salon, vui lòng kiểm tra hệ thống để xác nhận/huỷ lịch đặt. <br><br>Trân trọng,<br>TOCFIT team';
    $mail->AltBody = 'Xin chào, bạn có lịch đặt mới tại salon, vui lòng kiểm tra hệ thống để xác nhận/huỷ lịch đặt. Trân trọng, TOCFIT team';

    $mail->send();
    // Có thể log việc gửi email thành công
} catch (Exception $e) {
    // Log lỗi gửi email nếu có
    error_log("Could not send notification email: " . $mail->ErrorInfo);
}

// Đóng kết nối database
$conn->close();

// Chuyển hướng người dùng
header("Location: reply.html");
exit();
?>