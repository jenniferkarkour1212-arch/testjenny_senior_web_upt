<?php
// Check users table structure
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Checking Users Table Structure\n";
echo "==============================\n\n";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=parkspace_lebanon", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check users table structure
    echo "Users Table Structure:\n";
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        echo "  - {$column['Field']} ({$column['Type']}) - {$column['Null']} - {$column['Key']}\n";
    }
    echo "\n";
    
    // Show sample data from users
    echo "Sample User Data:\n";
    $stmt = $pdo->query("SELECT * FROM users LIMIT 1");
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        foreach ($user as $key => $value) {
            if ($key === 'password') {
                echo "  $key: " . substr($value, 0, 20) . "...\n";
            } else {
                echo "  $key: $value\n";
            }
        }
    } else {
        echo "No users in table\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}
?>
