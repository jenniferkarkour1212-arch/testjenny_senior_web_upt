<?php
// Simple admin login test
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing Admin Login (admin33@gmail.com)\n";
echo "======================================\n\n";

// Test database connection first
try {
    $pdo = new PDO("mysql:host=localhost;dbname=parkspace_lebanon", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connected\n\n";
    
    // Check admin user
    $email = 'admin33@gmail.com';
    $password = 'admin@123';
    
    echo "Looking for admin: $email\n";
    
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "✅ Admin found!\n";
        echo "  ID: " . $admin['id'] . "\n";
        echo "  Username: " . ($admin['username'] ?? 'N/A') . "\n";
        echo "  Email: " . $admin['email'] . "\n";
        echo "  Status: " . ($admin['status'] ?? 'N/A') . "\n";
        echo "  Role: " . ($admin['role'] ?? 'N/A') . "\n";
        
        // Test password
        if (password_verify($password, $admin['password'])) {
            echo "✅ Password is correct!\n";
            
            // Test the exact query from login.php
            $adminStmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? AND status = 'active'");
            $adminStmt->execute([$email]);
            $adminActive = $adminStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($adminActive) {
                echo "✅ Admin found with active status - Login should work!\n";
            } else {
                echo "❌ Admin not found with active status filter\n";
                echo "  Current status: " . ($admin['status'] ?? 'NULL') . "\n";
            }
        } else {
            echo "❌ Password is incorrect\n";
        }
    } else {
        echo "❌ Admin not found\n";
        
        // Show what's in the admins table
        $stmt = $pdo->query("SELECT email, username, status FROM admins");
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($admins)) {
            echo "No admin users in table\n";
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
