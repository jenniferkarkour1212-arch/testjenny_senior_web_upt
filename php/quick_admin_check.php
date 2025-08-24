<?php
// Quick admin check
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $pdo = new PDO("mysql:host=localhost;dbname=parkspace_lebanon", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Admin Table Check:\n";
    echo "==================\n";
    
    // Check admin user
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute(['admin33@gmail.com']);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "✅ Admin found:\n";
        echo "  ID: " . $admin['id'] . "\n";
        echo "  Username: " . ($admin['username'] ?? 'NULL') . "\n";
        echo "  Email: " . $admin['email'] . "\n";
        echo "  Status: " . ($admin['status'] ?? 'NULL') . "\n";
        echo "  Role: " . ($admin['role'] ?? 'NULL') . "\n";
        
        // Test password
        $testPassword = 'admin@123';
        if (password_verify($testPassword, $admin['password'])) {
            echo "✅ Password verification successful\n";
        } else {
            echo "❌ Password verification failed\n";
        }
    } else {
        echo "❌ Admin not found\n";
        
        // Show all admins
        $stmt = $pdo->query("SELECT email, username, status FROM admins");
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($admins)) {
            echo "No admin users exist in the table\n";
        } else {
            echo "Existing admins:\n";
            foreach ($admins as $a) {
                echo "  - {$a['email']} ({$a['username']}) - Status: {$a['status']}\n";
            }
        }
    }
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}
?>
