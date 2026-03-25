
<?php
require_once 'config.php';
session_start();


header('Content-Type: application/json');

if (!isset($_SESSION['salon_id'])) {
    http_response_code(401);
    Database::sendJSON(['error' => 'Unauthorized']);
    exit;
}

try {
    $conn = Database::getPDO();
    
    // Get current datetime
    $currentDateTime = date('Y-m-d H:i:s');
    
    // Query for upcoming appointments
    $upcomingStmt = $conn->prepare("
        SELECT a.id, a.appointment_code, a.service,a.service_done,
               DATE_FORMAT(a.appointment_date, '%Y-%m-%d') as appointment_date,
               TIME_FORMAT(a.appointment_time, '%H:%i') as appointment_time,
               a.status, a.notes, c.name as customer_name, c.phone,
               a.payment_amount,a.extra_require, 
               CONCAT(a.appointment_date, ' ', a.appointment_time) as full_datetime
        FROM appointments a
        JOIN customers c ON a.customer_id = c.id
        WHERE a.salon_id = :salon_id
        AND CONCAT(a.appointment_date, ' ', a.appointment_time) >= :current_datetime
        ORDER BY full_datetime ASC
    ");
    
    // Query for past appointments
    $pastStmt = $conn->prepare("
        SELECT a.id, a.appointment_code, a.service,a.service_done,
               DATE_FORMAT(a.appointment_date, '%Y-%m-%d') as appointment_date,
               TIME_FORMAT(a.appointment_time, '%H:%i') as appointment_time,
               a.status, a.notes, c.name as customer_name, c.phone,
               a.payment_amount,a.extra_require,
               CONCAT(a.appointment_date, ' ', a.appointment_time) as full_datetime
        FROM appointments a
        JOIN customers c ON a.customer_id = c.id
        WHERE a.salon_id = :salon_id
        AND CONCAT(a.appointment_date, ' ', a.appointment_time) < :current_datetime
        ORDER BY full_datetime DESC
    ");
    
    $upcomingStmt->execute([
        'salon_id' => $_SESSION['salon_id'],
        'current_datetime' => $currentDateTime
    ]);
    
    $pastStmt->execute([
        'salon_id' => $_SESSION['salon_id'],
        'current_datetime' => $currentDateTime
    ]);
    
    $upcomingAppointments = $upcomingStmt->fetchAll(PDO::FETCH_ASSOC);
    $pastAppointments = $pastStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Combine both arrays with upcoming first, then past
    $appointments = array_merge($upcomingAppointments, $pastAppointments);
    
    Database::sendJSON($appointments);
    
} catch(PDOException $e) {
    http_response_code(500);
    Database::sendJSON(['error' => 'Database error']);
}
?>