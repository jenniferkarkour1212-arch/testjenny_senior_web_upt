<?php
// Simple test file to debug database connection and admin table
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Test</h2>";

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
    
    // Test query admins table
    $stmt = $pdo->query("SELECT id, name, email, password, role, status FROM admins LIMIT 5");
    $admins = $stmt->fetchAll();
    
    echo "<h3>Admins Table Data:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Password (first 20 chars)</th><th>Role</th><th>Status</th></tr>";
    
    foreach ($admins as $admin) {
        $password_preview = substr($admin['password'], 0, 20) . (strlen($admin['password']) > 20 ? '...' : '');
        echo "<tr>";
        echo "<td>{$admin['id']}</td>";
        echo "<td>{$admin['name']}</td>";
        echo "<td>{$admin['email']}</td>";
        echo "<td>{$password_preview}</td>";
        echo "<td>{$admin['role']}</td>";
        echo "<td>{$admin['status']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test specific email lookup
    $test_email = 'jenny22@gmail.com';
    echo "<h3>Testing Email Lookup: {$test_email}</h3>";
    
    $stmt = $pdo->prepare("SELECT id, name, email, password, role, status FROM admins WHERE email = ? LIMIT 1");
    $stmt->execute([$test_email]);
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "<p style='color: green;'>✅ Found admin with email: {$test_email}</p>";
        echo "<p><strong>Name:</strong> {$admin['name']}</p>";
        echo "<p><strong>Password hash:</strong> " . substr($admin['password'], 0, 30) . "...</p>";
        echo "<p><strong>Role:</strong> {$admin['role']}</p>";
        echo "<p><strong>Status:</strong> {$admin['status']}</p>";
        
        // Test password verification
        $test_password = 'jenny12';
        echo "<h4>Testing Password: {$test_password}</h4>";
        
        $stored = $admin['password'];
        $ok = false;
        
        if (str_starts_with($stored, '$')) {
            // bcrypt
            $ok = password_verify($test_password, $stored);
            echo "<p>Bcrypt verification: " . ($ok ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
        } else {
            // plain text or other hash
            $ok = ($stored === $test_password);
            echo "<p>Plain text comparison: " . ($ok ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
        }
        
        if ($ok) {
            echo "<p style='color: green; font-weight: bold;'>🎉 PASSWORD VERIFICATION SUCCESSFUL!</p>";
        } else {
            echo "<p style='color: red; font-weight: bold;'>❌ PASSWORD VERIFICATION FAILED!</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ No admin found with email: {$test_email}</p>";
    }
    
} catch (Throwable $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
