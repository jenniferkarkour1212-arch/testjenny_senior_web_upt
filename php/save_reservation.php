<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO reservations (spot_number, customer_name, customer_phone, vehicle_plate, vehicle_type, arrival_time, duration_hours, arrival_duration_minutes, total_amount, status, expires_at, arrival_expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', ?, ?)");
        
        $stmt->execute([
            $data['spotNumber'],
            $data['name'],
            $data['phone'],
            $data['plate'],
            $data['vehicleType'],
            $data['arrivalTime'],
            $data['duration'],
            $data['arrivalDuration'],
            $data['totalAmount'],
            $data['expiresAt'],
            $data['arrivalExpiresAt']
        ]);
        
        // Update spot status
        $updateSpot = $pdo->prepare("UPDATE parking_spots SET status = 'reserved' WHERE spot_number = ?");
        $updateSpot->execute([$data['spotNumber']]);
        
        echo json_encode(['success' => true, 'reservation_id' => $pdo->lastInsertId()]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
?>