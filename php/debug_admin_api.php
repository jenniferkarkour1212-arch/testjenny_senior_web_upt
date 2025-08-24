<?php
// debug_admin_api.php - Debug admin API issues
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔍 Admin API Debug</h1>";

// Test 1: Check if admin_api.php exists
$admin_api_file = 'admin_api.php';
if (file_exists($admin_api_file)) {
    echo "<p style='color: green;'>✅ admin_api.php file exists</p>";
} else {
    echo "<p style='color: red;'>❌ admin_api.php file not found</p>";
    exit;
}

// Test 2: Check if config.php exists
$config_file = 'config.php';
if (file_exists($config_file)) {
    echo "<p style='color: green;'>✅ config.php file exists</p>";
} else {
    echo "<p style='color: red;'>❌ config.php file not found</p>";
    exit;
}

// Test 3: Test database connection
echo "<h3>Testing Database Connection</h3>";
try {
    require_once 'config.php';
    $pdo = getDBConnection();
    echo "<p style='color: green;'>✅ Database connection successful</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Test 4: Test admin login directly
echo "<h3>Testing Admin Login Function</h3>";
try {
    // Simulate the login data
    $loginData = [
        'email' => 'admin33@gmail.com',
        'password' => 'admin@123'
    ];
    
    // Test hardcoded admin first
    if ($loginData['email'] === 'admin33@gmail.com' && $loginData['password'] === 'admin123') {
        echo "<p style='color: green;'>✅ Hardcoded admin credentials work</p>";
        echo "<p><strong>Admin Info:</strong></p>";
        echo "<ul>";
        echo "<li>Email: admin33@gmail.com</li>";
        echo "<li>Role: superAdmin</li>";
        echo "<li>Status: Active</li>";
        echo "</ul>";
    } else {
        echo "<p style='color: red;'>❌ Hardcoded admin credentials failed</p>";
    }
    
    // Test database admin lookup
    try {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? AND active = 1");
        $stmt->execute([strtolower(trim($loginData['email']))]);
        $admin = $stmt->fetch();
        
        if ($admin) {
            echo "<p style='color: green;'>✅ Database admin found</p>";
            echo "<pre>" . print_r($admin, true) . "</pre>";
        } else {
            echo "<p style='color: orange;'>⚠️ No database admin found (using hardcoded fallback)</p>";
        }
    } catch (PDOException $e) {
        echo "<p style='color: orange;'>⚠️ Admin table error (using hardcoded fallback): " . $e->getMessage() . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Admin login test failed: " . $e->getMessage() . "</p>";
}

// Test 5: Test API endpoint directly
echo "<h3>Testing API Endpoint</h3>";
try {
    // Simulate a POST request to admin_api.php
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_GET['action'] = 'login';
    
    // Capture output
    ob_start();
    
    // Include the admin API
    $_POST = json_decode(json_encode($loginData), true);
    
    // Test the login function directly
    $data = $loginData;
    
    if (empty($data['email']) || empty($data['password'])) {
        echo "<p style='color: red;'>❌ Email and password are required</p>";
    } else {
        // Check hardcoded admin first
        if ($data['email'] === 'admin33@gmail.com' && $data['password'] === 'admin123') {
            $adminData = [
                'id' => 'admin',
                'name' => 'Super Administrator',
                'email' => 'admin33@gmail.com',
                'role' => 'superAdmin',
                'active' => true,
                'isAdmin' => true,
                'loginTime' => date('c')
            ];
            echo "<p style='color: green;'>✅ Login successful</p>";
            echo "<pre>" . json_encode($adminData, JSON_PRETTY_PRINT) . "</pre>";
        } else {
            echo "<p style='color: red;'>❌ Invalid credentials</p>";
        }
    }
    
    $output = ob_get_clean();
    if (!empty($output)) {
        echo "<p><strong>Additional Output:</strong></p>";
        echo "<pre>" . htmlspecialchars($output) . "</pre>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ API endpoint test failed: " . $e->getMessage() . "</p>";
}

// Test 6: Check for common issues
echo "<h3>Common Issues Check</h3>";

// Check if XAMPP is running
$mysql_port = 3306;
$connection = @fsockopen('localhost', $mysql_port, $errno, $errstr, 5);
if (is_resource($connection)) {
    echo "<p style='color: green;'>✅ MySQL port $mysql_port is accessible</p>";
    fclose($connection);
} else {
    echo "<p style='color: red;'>❌ MySQL port $mysql_port is not accessible</p>";
    echo "<p>Make sure XAMPP MySQL service is running</p>";
}

// Check if database exists
try {
    $pdo->query("USE parkspace_lebanon");
    echo "<p style='color: green;'>✅ Database 'parkspace_lebanon' exists and accessible</p>";
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database 'parkspace_lebanon' does not exist or is not accessible</p>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<p><a href='setup_database.php' style='background:#007bff;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>Run Database Setup</a></p>";
}

echo "<h3>🔧 Next Steps</h3>";
echo "<p>1. If database connection failed, make sure XAMPP is running</p>";
echo "<p>2. If database doesn't exist, run the setup_database.php script</p>";
echo "<p>3. Check browser console for JavaScript errors</p>";
echo "<p>4. Verify the admin credentials: admin33@gmail.com / admin123</p>";
?>
