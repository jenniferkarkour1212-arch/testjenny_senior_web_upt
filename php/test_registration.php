<?php
// Test the registration system
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Testing Registration System</h2>";

// Test 1: Check if register.php exists
if (file_exists('register.php')) {
    echo "<p style='color: green;'>✅ register.php file exists</p>";
} else {
    echo "<p style='color: red;'>❌ register.php file not found</p>";
    exit;
}

// Test 2: Test database connection
$db_host = 'localhost';
$db_name = 'parkspace_lebanon';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Test 3: Check users table structure
    echo "<h3>Users Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "<td>{$column['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test 4: Check current users count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    echo "<p><strong>Current users in database:</strong> {$result['count']}</p>";
    
    // Test 5: Test registration API endpoint
    echo "<h3>Testing Registration API:</h3>";
    
    $test_data = [
        'name' => 'Test User',
        'email' => 'test' . time() . '@example.com',
        'phone' => '03123456',
        'licensePlate' => '123456',
        'password' => 'testpass123',
        'confirmPassword' => 'testpass123'
    ];
    
    $post_data = http_build_query($test_data);
    
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => $post_data
        ]
    ]);
    
    $url = 'http://localhost/car_parking/register.php';
    echo "<p>Testing URL: <code>$url</code></p>";
    
    try {
        $response = file_get_contents($url, false, $context);
        if ($response === false) {
            echo "<p style='color: red;'>❌ Failed to get response from register.php</p>";
        } else {
            echo "<p style='color: green;'>✅ Got response from register.php</p>";
            echo "<p><strong>Response:</strong></p>";
            echo "<pre>" . htmlspecialchars($response) . "</pre>";
            
            // Try to decode JSON
            $json_data = json_decode($response, true);
            if ($json_data) {
                echo "<p><strong>Decoded JSON:</strong></p>";
                echo "<pre>" . print_r($json_data, true) . "</pre>";
                
                if ($json_data['success']) {
                    echo "<p style='color: green; font-weight: bold;'>🎉 Registration test successful!</p>";
                    
                    // Check if user was actually added to database
                    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
                    $result = $stmt->fetch();
                    echo "<p><strong>Users in database after test:</strong> {$result['count']}</p>";
                    
                    // Clean up test user
                    $stmt = $pdo->prepare("DELETE FROM users WHERE email = ?");
                    $stmt->execute([$test_data['email']]);
                    echo "<p style='color: blue;'>🧹 Test user cleaned up</p>";
                    
                } else {
                    echo "<p style='color: red;'>❌ Registration test failed: {$json_data['message']}</p>";
                }
            } else {
                echo "<p style='color: red;'>❌ Response is not valid JSON</p>";
            }
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
    }
    
} catch (Throwable $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
