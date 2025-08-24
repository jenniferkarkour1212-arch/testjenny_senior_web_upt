<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

include 'config.php';

try {
    $stmt = $pdo->query("SELECT r.*, ps.spot_type, ps.distance FROM reservations r LEFT JOIN parking_spots ps ON r.spot_number = ps.spot_number WHERE r.status IN ('confirmed', 'active') AND r.arrival_expires_at > NOW()");
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'reservations' => $reservations]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>