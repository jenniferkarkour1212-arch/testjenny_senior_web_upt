<?php
// Test the actual login endpoint
echo "Testing Login Endpoint\n";
echo "======================\n\n";

// Test admin login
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

echo "Testing admin login with:\n";
echo "  Email: admin33@gmail.com\n";
echo "  Password: admin@123\n\n";

$response = file_get_contents('http://localhost/jenny_senior_web_upt/login.php', false, $context);

if ($response !== false) {
    echo "✅ Response received\n";
    echo "Length: " . strlen($response) . " characters\n";
    echo "Content: " . $response . "\n\n";
    
    // Check if it's valid JSON
    $data = json_decode($response, true);
    if ($data !== null) {
        echo "✅ Valid JSON response\n";
        echo "Success: " . ($data['success'] ? 'Yes' : 'No') . "\n";
        echo "Message: " . ($data['message'] ?? 'No message') . "\n";
        
        if (isset($data['user'])) {
            echo "User data: " . json_encode($data['user'], JSON_PRETTY_PRINT) . "\n";
        }
    } else {
        echo "❌ Invalid JSON response\n";
        echo "JSON Error: " . json_last_error_msg() . "\n";
        echo "First 200 chars: " . substr($response, 0, 200) . "\n";
    }
} else {
    echo "❌ No response received\n";
}
?>
