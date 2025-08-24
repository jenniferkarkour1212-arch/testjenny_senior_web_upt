<?php
// Test login endpoint using cURL to see raw response
echo "Testing Admin Login via HTTP Request\n";
echo "====================================\n\n";

// Initialize cURL
$ch = curl_init();

// Set cURL options
curl_setopt($ch, CURLOPT_URL, 'http://localhost/jenny_senior_web_upt/login.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'email' => 'admin33@gmail.com',
    'password' => 'admin@123'
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/x-www-form-urlencoded'
]);

// Execute request
$response = curl_exec($ch);

if (curl_error($ch)) {
    echo "cURL Error: " . curl_error($ch) . "\n";
} else {
    echo "Full Response:\n";
    echo "==============\n";
    echo $response . "\n\n";
    
    // Get response info
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    
    echo "HTTP Status Code: " . $http_code . "\n";
    echo "Header Size: " . $header_size . "\n\n";
    
    // Separate headers and body
    $headers = substr($response, 0, $header_size);
    $body = substr($response, $header_size);
    
    echo "Headers:\n";
    echo "========\n";
    echo $headers . "\n";
    
    echo "Body:\n";
    echo "=====\n";
    echo $body . "\n\n";
    
    echo "Body Length: " . strlen($body) . "\n";
    echo "Is Valid JSON: " . (json_decode($body) !== null ? 'Yes' : 'No') . "\n";
    
    if (json_decode($body) === null && !empty($body)) {
        echo "JSON Error: " . json_last_error_msg() . "\n";
        echo "First 200 chars of body: " . substr($body, 0, 200) . "\n";
    }
}

curl_close($ch);
?>

