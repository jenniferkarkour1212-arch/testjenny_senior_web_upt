<?php
// test_auth.php - Test authentication endpoints
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Authentication System Test</h1>";

// Test 1: Check database connection
echo "<h2>Test 1: Database Connection</h2>";
try {
    $pdo = new PDO("mysql:host=localhost;dbname=parkspace_lebanon", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color:green;'>✅ Database connection successful</p>";
} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Test 2: Check if tables exist
echo "<h2>Test 2: Table Verification</h2>";
$tables = ['users', 'admins', 'parking_spots', 'reservations'];
foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
        $count = $stmt->fetchColumn();
        echo "<p style='color:green;'>✅ Table '$table' exists with $count records</p>";
    } catch (PDOException $e) {
        echo "<p style='color:red;'>❌ Table '$table' error: " . $e->getMessage() . "</p>";
    }
}

// Test 3: Check admin user
echo "<h2>Test 3: Admin User Verification</h2>";
try {
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute(['admin33@gmail.com']);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "<p style='color:green;'>✅ Admin user found: " . $admin['email'] . "</p>";
        echo "<p>Username: " . $admin['username'] . "</p>";
        echo "<p>Role: " . $admin['role'] . "</p>";
        echo "<p>Status: " . $admin['status'] . "</p>";
        
        // Test password verification
        if (password_verify('admin@123', $admin['password'])) {
            echo "<p style='color:green;'>✅ Admin password verification successful</p>";
        } else {
            echo "<p style='color:red;'>❌ Admin password verification failed</p>";
        }
    } else {
        echo "<p style='color:red;'>❌ Admin user not found</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Admin check error: " . $e->getMessage() . "</p>";
}

// Test 4: Test registration endpoint
echo "<h2>Test 4: Registration Endpoint Test</h2>";
$testUser = [
    'name' => 'Test User',
    'email' => 'test' . time() . '@example.com',
    'phone' => '03123456',
    'licensePlate' => '999999',
    'password' => 'testpass123'
];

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
    $data = json_decode($response, true);
    if ($data && isset($data['success'])) {
        if ($data['success']) {
            echo "<p style='color:green;'>✅ Registration test successful</p>";
            echo "<p>Response: " . $data['message'] . "</p>";
        } else {
            echo "<p style='color:red;'>❌ Registration test failed: " . $data['message'] . "</p>";
        }
    } else {
        echo "<p style='color:red;'>❌ Invalid response format</p>";
        echo "<p>Raw response: " . htmlspecialchars($response) . "</p>";
    }
} else {
    echo "<p style='color:red;'>❌ Could not reach registration endpoint</p>";
}

// Test 5: Test login endpoint
echo "<h2>Test 5: Login Endpoint Test</h2>";
$loginData = [
    'email' => 'admin33@gmail.com',
    'password' => 'admin@123'
];

$postData = http_build_query($loginData);
$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => $postData
    ]
]);

$response = file_get_contents('http://localhost/jenny_senior_web_upt/login.php', false, $context);
if ($response !== false) {
    $data = json_decode($response, true);
    if ($data && isset($data['success'])) {
        if ($data['success']) {
            echo "<p style='color:green;'>✅ Admin login test successful</p>";
            echo "<p>Response: " . $data['message'] . "</p>";
        } else {
            echo "<p style='color:red;'>❌ Admin login test failed: " . $data['message'] . "</p>";
        }
    } else {
        echo "<p style='color:red;'>❌ Invalid login response format</p>";
        echo "<p>Raw response: " . htmlspecialchars($response) . "</p>";
    }
} else {
    echo "<p style='color:red;'>❌ Could not reach login endpoint</p>";
}

// Test 6: Check for any existing users
echo "<h2>Test 6: Existing Users Check</h2>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();
    echo "<p>Total users in database: $userCount</p>";
    
    if ($userCount > 0) {
        $stmt = $pdo->query("SELECT name, email, status FROM users LIMIT 5");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<p>Sample users:</p><ul>";
        foreach ($users as $user) {
            echo "<li>{$user['name']} ({$user['email']}) - Status: {$user['status']}</li>";
        }
        echo "</ul>";
    }
} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Users check error: " . $e->getMessage() . "</p>";
}

echo "<h2>Test Summary</h2>";
echo "<p><a href='login.html' style='background:#007bff;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>Go to Login Page</a></p>";
echo "<p><a href='admin.html' style='background:#28a745;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>Go to Admin Panel</a></p>";
?>

