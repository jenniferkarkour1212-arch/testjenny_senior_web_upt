<?php
// Fix users table by adding missing columns
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Fixing Users Table Structure\n";
echo "============================\n\n";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=parkspace_lebanon", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Database connected\n\n";
    
    // Add missing columns
    $alterQueries = [
        "ALTER TABLE users ADD COLUMN password VARCHAR(255) NOT NULL AFTER license_plate",
        "ALTER TABLE users ADD COLUMN active TINYINT(1) DEFAULT 1 AFTER password"
    ];
    
    foreach ($alterQueries as $query) {
        echo "Executing: $query\n";
        try {
            $pdo->exec($query);
            echo "✅ Success\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
                echo "ℹ️ Column already exists\n";
            } else {
                echo "❌ Error: " . $e->getMessage() . "\n";
            }
        }
    }
    
    echo "\nUpdated table structure:\n";
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $column) {
        echo "  - {$column['Field']} ({$column['Type']}) - {$column['Null']} - {$column['Key']}\n";
    }
    
    echo "\n✅ Users table structure updated!\n";
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}
?>
