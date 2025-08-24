<?php
// test_connection.php - Test database connection
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Database Connection Test</h1>";

try {
    // Test basic MySQL connection
    $servername = "localhost";
    $username = "root";
    $password = "";
    
    echo "<p>Testing MySQL connection...</p>";
    
    $pdo = new PDO("mysql:host=$servername", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color:green;'>✅ MySQL connection successful</p>";
    
    // Test database creation
    $dbname = "parkspace_lebanon";
    echo "<p>Testing database '$dbname'...</p>";
    
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p style='color:green;'>✅ Database '$dbname' created/verified</p>";
    
    // Test database selection
    $pdo->exec("USE `$dbname`");
    echo "<p style='color:green;'>✅ Database selected successfully</p>";
    
    // Test table creation
    echo "<p>Testing table creation...</p>";
    
    $sql = "CREATE TABLE IF NOT EXISTS `test_table` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `test_field` VARCHAR(50) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($sql);
    echo "<p style='color:green;'>✅ Test table created successfully</p>";
    
    // Test insert
    $stmt = $pdo->prepare("INSERT INTO test_table (test_field) VALUES (?)");
    $stmt->execute(['Test data']);
    echo "<p style='color:green;'>✅ Test insert successful</p>";
    
    // Test select
    $stmt = $pdo->query("SELECT * FROM test_table");
    $result = $stmt->fetch();
    echo "<p style='color:green;'>✅ Test select successful</p>";
    
    // Clean up test table
    $pdo->exec("DROP TABLE test_table");
    echo "<p style='color:green;'>✅ Test table cleaned up</p>";
    
    echo "<h2 style='color:green;'>🎉 All database tests passed!</h2>";
    echo "<p>Your database is working correctly and ready for the ParkSpace system.</p>";
    echo "<p><a href='setup_database.php' style='background:#007bff;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>Run Full Database Setup</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Database Error: " . $e->getMessage() . "</p>";
    echo "<p>Please check:</p>";
    echo "<ul>";
    echo "<li>XAMPP is running</li>";
    echo "<li>MySQL service is started</li>";
    echo "<li>MySQL credentials are correct</li>";
    echo "<li>Port 3306 is not blocked</li>";
    echo "</ul>";
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ General Error: " . $e->getMessage() . "</p>";
}
?>
