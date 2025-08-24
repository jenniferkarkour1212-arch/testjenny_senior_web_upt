<?php
// Debug admin login
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Debug Admin Login\n";
echo "=================\n\n";

try {
    // Test database connection
    $pdo = new PDO("mysql:host=localhost;dbname=parkspace_lebanon", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connection successful\n\n";
    
    // Check if admin table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'admins'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Admins table exists\n";
    } else {
        echo "❌ Admins table does not exist\n";
        exit;
    }
    
    // Check admin user
    $email = 'admin33@gmail.com';
    $password = 'admin@123';
    
    echo "Checking admin: $email\n";
    
    $adminStmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
    $adminStmt->execute([$email]);
    $admin = $adminStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "✅ Admin found:\n";
        echo "  ID: " . $admin['id'] . "\n";
        echo "  Username: " . $admin['username'] . "\n";
        echo "  Email: " . $admin['email'] . "\n";
        echo "  Status: " . $admin['status'] . "\n";
        echo "  Role: " . $admin['role'] . "\n";
        
        // Test password verification
        if (password_verify($password, $admin['password'])) {
            echo "✅ Password verification successful\n";
        } else {
            echo "❌ Password verification failed\n";
            echo "  Stored hash: " . $admin['password'] . "\n";
            echo "  Test password: $password\n";
        }
        
        // Test with status filter
        $adminStmt2 = $pdo->prepare("SELECT * FROM admins WHERE email = ? AND status = 'active'");
        $adminStmt2->execute([$email]);
        $admin2 = $adminStmt2->fetch(PDO::FETCH_ASSOC);
        
        if ($admin2) {
            echo "✅ Admin found with active status\n";
        } else {
            echo "❌ Admin not found with active status\n";
        }
        
    } else {
        echo "❌ Admin not found\n";
        
        // Check what admins exist
        $stmt = $pdo->query("SELECT email, username, status FROM admins");
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "Existing admins:\n";
        foreach ($admins as $a) {
            echo "  - {$a['email']} ({$a['username']}) - Status: {$a['status']}\n";
        }
    }
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ General error: " . $e->getMessage() . "\n";
}
?>

