<?php
// Fix admin password
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Fixing Admin Password\n";
echo "=====================\n\n";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=parkspace_lebanon", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $email = 'admin33@gmail.com';
    $newPassword = 'admin@123';
    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    
    echo "Updating admin password for: $email\n";
    echo "New password: $newPassword\n";
    echo "New hash: " . substr($newHash, 0, 20) . "...\n\n";
    
    // Update the password
    $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE email = ?");
    $result = $stmt->execute([$newHash, $email]);
    
    if ($result) {
        echo "✅ Password updated successfully!\n\n";
        
        // Verify the update
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($admin && password_verify($newPassword, $admin['password'])) {
            echo "✅ Password verification successful!\n";
            echo "Admin login should now work with:\n";
            echo "  Email: $email\n";
            echo "  Password: $newPassword\n";
        } else {
            echo "❌ Password verification failed after update\n";
        }
    } else {
        echo "❌ Failed to update password\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}
?>
