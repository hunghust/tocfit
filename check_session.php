<?php
require_once 'session_config.php';
require_once 'config.php';

// Khởi tạo Session Manager
$sessionManager = new SessionManager();

// Kiểm tra trạng thái đăng nhập
$customerLoggedIn = isset($_SESSION['customer_id']) && !empty($_SESSION['customer_id']);
$salonLoggedIn = isset($_SESSION['salon_id']) && !empty($_SESSION['salon_id']);

// Thêm thời gian còn lại của session
$timeLeft = isset($_SESSION['LAST_ACTIVITY'])
    ? $sessionManager->getLifetime() - (time() - $_SESSION['LAST_ACTIVITY'])
    : $sessionManager->getLifetime();

// Đảm bảo không cache response
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Content-Type: application/json');

// Trả về kết quả
Database::sendJSON([
    'customerLoggedIn' => $customerLoggedIn,
    'salonLoggedIn' => $salonLoggedIn,
    'timeLeft' => $timeLeft
]);
?>