<?php
// Test file to verify admin.php API is working
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Testing Admin API Endpoint</h2>";

// Test 1: Check if admin.php exists and is accessible
$admin_file = 'admin.php';
if (file_exists($admin_file)) {
    echo "<p style='color: green;'>✅ admin.php file exists</p>";
} else {
    echo "<p style='color: red;'>❌ admin.php file not found</p>";
    exit;
}

// Test 2: Test the login action directly
echo "<h3>Testing Login Action</h3>";

// Simulate a POST request to admin.php
$post_data = json_encode([
    'email' => 'jenny22@gmail.com',
    'password' => 'jenny12'
]);

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/json',
        'content' => $post_data
    ]
]);

$url = 'http://localhost/car_parking/admin.php?action=login';
echo "<p>Testing URL: <code>$url</code></p>";

try {
    $response = file_get_contents($url, false, $context);
    if ($response === false) {
        echo "<p style='color: red;'>❌ Failed to get response from admin.php</p>";
        echo "<p>HTTP response headers: " . print_r($http_response_header, true) . "</p>";
    } else {
        echo "<p style='color: green;'>✅ Got response from admin.php</p>";
        echo "<p><strong>Response:</strong></p>";
        echo "<pre>" . htmlspecialchars($response) . "</pre>";
        
        // Try to decode JSON
        $json_data = json_decode($response, true);
        if ($json_data) {
            echo "<p><strong>Decoded JSON:</strong></p>";
            echo "<pre>" . print_r($json_data, true) . "</pre>";
        } else {
            echo "<p style='color: red;'>❌ Response is not valid JSON</p>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
}

// Test 3: Check if we can access admin.php directly
echo "<h3>Testing Direct Access to admin.php</h3>";
$direct_url = 'http://localhost/car_parking/admin.php';
echo "<p>Direct URL: <code>$direct_url</code></p>";

try {
    $direct_response = file_get_contents($direct_url);
    if ($direct_response === false) {
        echo "<p style='color: red;'>❌ Cannot access admin.php directly</p>";
    } else {
        echo "<p style='color: green;'>✅ Can access admin.php directly</p>";
        echo "<p><strong>Response:</strong></p>";
        echo "<pre>" . htmlspecialchars(substr($direct_response, 0, 500)) . "...</pre>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
}
?>
