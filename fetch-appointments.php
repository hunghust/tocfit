<?php

require_once 'config.php';
// fetch-appointments.php
session_start();
$customer_id = $_SESSION['customer_id'];
$conn = Database::getConnection();

// Get current timestamp for comparison
$currentDateTime = date('Y-m-d H:i:s');

// Modify SQL to get all appointments
$sql = "SELECT a.*, s.name as salon_name 
        FROM appointments a 
        JOIN salons s ON a.salon_id = s.id 
        WHERE a.customer_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$appointments = [];

while ($row = $result->fetch_assoc()) {
    // Convert appointment date and time to timestamp for comparison
    $appointmentDateTime = $row['appointment_date'] . ' ' . $row['appointment_time'];
    $row['timestamp'] = strtotime($appointmentDateTime);
    $row['is_past'] = $row['timestamp'] < time();
    
    // Format date and time for display
    $row['appointment_date'] = date('d/m/Y', strtotime($row['appointment_date']));
    $row['appointment_time'] = date('H:i', strtotime($row['appointment_time']));
    $appointments[] = $row;
}

// Custom sorting function
usort($appointments, function($a, $b) {
    // If one is past and one is future, future comes first
    if ($a['is_past'] !== $b['is_past']) {
        return $a['is_past'] ? 1 : -1;
    }
    
    // If both are future appointments, earlier comes first
    if (!$a['is_past'] && !$b['is_past']) {
        return $a['timestamp'] - $b['timestamp'];
    }
    
    // If both are past appointments, more recent comes first
    return $b['timestamp'] - $a['timestamp'];
});

// Remove temporary sorting fields before sending
foreach ($appointments as &$appointment) {
    unset($appointment['timestamp']);
    unset($appointment['is_past']);
}

Database::sendJSON($appointments);