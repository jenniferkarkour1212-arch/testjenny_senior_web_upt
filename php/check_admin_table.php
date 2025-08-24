<?php
// Check admin table structure and data
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Checking Admin Table\n";
echo "===================\n\n";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=parkspace_lebanon", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check table structure
    echo "Table Structure:\n";
    $stmt = $pdo->query("DESCRIBE admins");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        echo "  - {$column['Field']} ({$column['Type']}) - {$column['Null']} - {$column['Key']}\n";
    }
    echo "\n";
    
    // Check data
    echo "Table Data:\n";
    $stmt = $pdo->query("SELECT * FROM admins");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($admins)) {
        echo "❌ No admin users found!\n";
        echo "Let's create one...\n";
        
        // Create admin user
        $adminEmail = 'admin33@gmail.com';
        $adminPassword = password_hash('admin@123', PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO admins (username, email, password, role, status) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute(['admin', $adminEmail, $adminPassword, 'super_admin', 'active']);
        
        if ($result) {
            echo "✅ Admin user created successfully\n";
        } else {
            echo "❌ Failed to create admin user\n";
        }
    } else {
        echo "Found " . count($admins) . " admin(s):\n";
        foreach ($admins as $admin) {
            echo "  Admin ID: " . $admin['id'] . "\n";
            echo "  Username: " . ($admin['username'] ?? 'NULL') . "\n";
            echo "  Email: " . ($admin['email'] ?? 'NULL') . "\n";
            echo "  Role: " . ($admin['role'] ?? 'NULL') . "\n";
            echo "  Status: " . ($admin['status'] ?? 'NULL') . "\n";
            echo "  Password Hash: " . substr($admin['password'] ?? 'NULL', 0, 20) . "...\n";
            echo "  Created: " . ($admin['created_at'] ?? 'NULL') . "\n";
            echo "  ---\n";
        }
    }
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}
?>

