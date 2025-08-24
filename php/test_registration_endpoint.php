<?php
// Test user registration endpoint
echo "Testing User Registration Endpoint\n";
echo "==================================\n\n";

// Generate unique test data
$testUser = [
    'name' => 'Test User',
    'email' => 'test' . time() . '@example.com',
    'phone' => '03123456',
    'licensePlate' => '999999',
    'password' => 'testpass123'
];

echo "Testing registration with:\n";
echo "  Name: " . $testUser['name'] . "\n";
echo "  Email: " . $testUser['email'] . "\n";
echo "  Phone: " . $testUser['phone'] . "\n";
echo "  License Plate: " . $testUser['licensePlate'] . "\n";
echo "  Password: " . $testUser['password'] . "\n\n";

$postData = http_build_query($testUser);
$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => $postData
    ]
]);

$response = file_get_contents('http://localhost/jenny_senior_web_upt/register.php', false, $context);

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
        
        // If successful, test login with the new user
        if ($data['success']) {
            echo "\nTesting login with newly registered user...\n";
            
            $loginData = [
                'email' => $testUser['email'],
                'password' => $testUser['password']
            ];
            
            $loginPostData = http_build_query($loginData);
            $loginContext = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => 'Content-Type: application/x-www-form-urlencoded',
                    'content' => $loginPostData
                ]
            ]);
            
            $loginResponse = file_get_contents('http://localhost/jenny_senior_web_upt/login.php', false, $loginContext);
            
            if ($loginResponse !== false) {
                $loginData = json_decode($loginResponse, true);
                if ($loginData !== null) {
                    echo "Login response: " . $loginData['message'] . "\n";
                }
            }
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
