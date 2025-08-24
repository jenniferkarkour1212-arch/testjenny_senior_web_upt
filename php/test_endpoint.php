<?php
header('Content-Type: application/json; charset=utf-8');

echo json_encode([
    'status' => 'success',
    'message' => 'Test endpoint working',
    'method' => $_SERVER['REQUEST_METHOD'],
    'action' => $_GET['action'] ?? 'none',
    'post_data' => file_get_contents('php://input'),
    'timestamp' => date('Y-m-d H:i:s')
]);
?>
