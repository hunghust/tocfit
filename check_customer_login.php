<?php
require_once 'config.php';
session_start();
$conn = Database::getConnection();

header('Content-Type: application/json');

if (isset($_SESSION['customer_id'])) {
    Database::sendJSON(['loggedIn' => true]);
} else {
    Database::sendJSON(['loggedIn' => false]);
}
?>
