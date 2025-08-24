<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$url = 'http://localhost/jenny_senior_web_upt/admin_api.php?action=login';
$payload = json_encode([
    'email' => 'admin33@gmail.com',
    'password' => 'admin@123'
]);

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\nAccept: application/json",
        'content' => $payload,
        'ignore_errors' => true
    ]
]);

$response = file_get_contents($url, false, $context);

if ($response === false) {
    echo "No response from server\n";
    exit;
}

echo "Raw response:\n";
echo $response . "\n\n";

$data = json_decode($response, true);
if ($data === null) {
    echo "Invalid JSON: " . json_last_error_msg() . "\n";
} else {
    echo "Valid JSON. Keys: " . implode(', ', array_keys($data)) . "\n";
}
