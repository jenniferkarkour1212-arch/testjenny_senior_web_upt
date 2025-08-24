<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$ch = curl_init('http://localhost/jenny_senior_web_upt/admin_api.php?action=login');
$payload = json_encode([
    'email' => 'admin33@gmail.com',
    'password' => 'admin@123'
]);

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: application/json'
    ],
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_VERBOSE => true
]);

$response = curl_exec($ch);

if ($response === false) {
    echo 'cURL error: ' . curl_error($ch) . "\n";
    curl_close($ch);
    exit;
}

$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$headers = substr($response, 0, $headerSize);
$body = substr($response, $headerSize);

curl_close($ch);

echo "HTTP Status: $status\n\n";
echo "Headers:\n$headers\n";
echo "Body:\n$body\n\n";

$decoded = json_decode($body, true);
if ($decoded === null) {
    echo 'JSON parse error: ' . json_last_error_msg() . "\n";
} else {
    echo 'Parsed JSON keys: ' . implode(', ', array_keys($decoded)) . "\n";
}
