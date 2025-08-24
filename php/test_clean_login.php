<?php
// Test the clean login endpoint
echo "Testing Clean Admin Login\n";
echo "========================\n\n";

// Simulate POST request
$postData = http_build_query([
    'email' => 'admin33@gmail.com',
    'password' => 'admin@123'
]);

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => $postData
    ]
]);

$response = file_get_contents('http://localhost/jenny_senior_web_upt/login_clean.php', false, $context);

if ($response !== false) {
    echo "Response received:\n";
    echo "Length: " . strlen($response) . "\n";
    echo "Content: " . $response . "\n\n";
    
    $data = json_decode($response, true);
    if ($data !== null) {
        echo "✅ Valid JSON response\n";
        echo "Success: " . ($data['success'] ? 'Yes' : 'No') . "\n";
        echo "Message: " . ($data['message'] ?? 'No message') . "\n";
    } else {
        echo "❌ Invalid JSON response\n";
        echo "JSON Error: " . json_last_error_msg() . "\n";
        echo "First 100 chars: " . substr($response, 0, 100) . "\n";
    }
} else {
    echo "❌ No response received\n";
}
?>

