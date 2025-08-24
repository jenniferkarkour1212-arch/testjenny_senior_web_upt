<?php
// Test fixed admin login
echo "Testing Fixed Admin Login\n";
echo "=========================\n\n";

// Test database connection first
try {
    $pdo = new PDO("mysql:host=localhost;dbname=parkspace_lebanon", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connected\n\n";
    
    // Test admin query with correct column names
    $email = 'admin33@gmail.com';
    $password = 'admin@123';
    
    echo "Testing admin query: SELECT * FROM admins WHERE email = ? AND active = 1\n";
    
    $adminStmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? AND active = 1");
    $adminStmt->execute([$email]);
    $admin = $adminStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "✅ Admin found with active status!\n";
        echo "  ID: " . $admin['id'] . "\n";
        echo "  Name: " . $admin['name'] . "\n";
        echo "  Email: " . $admin['email'] . "\n";
        echo "  Role: " . $admin['role'] . "\n";
        echo "  Active: " . $admin['active'] . "\n";
        
        // Test password verification
        if (password_verify($password, $admin['password'])) {
            echo "✅ Password verification successful!\n";
            echo "Admin login should now work!\n";
        } else {
            echo "❌ Password verification failed\n";
        }
    } else {
        echo "❌ Admin not found with active status\n";
        
        // Check if admin exists without status filter
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        $adminCheck = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($adminCheck) {
            echo "Admin exists but active = " . $adminCheck['active'] . "\n";
        } else {
            echo "Admin not found at all\n";
        }
    }
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}
?>
