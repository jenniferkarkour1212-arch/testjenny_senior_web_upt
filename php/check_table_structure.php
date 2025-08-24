<?php
// Check the exact structure of the admins table
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Checking Admins Table Structure</h2>";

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
    
    // Check table structure
    echo "<h3>Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE admins");
    $columns = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "<td>{$column['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check for triggers
    echo "<h3>Database Triggers:</h3>";
    $stmt = $pdo->query("SHOW TRIGGERS");
    $triggers = $stmt->fetchAll();
    
    if (empty($triggers)) {
        echo "<p>No triggers found.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Trigger</th><th>Event</th><th>Table</th><th>Statement</th></tr>";
        
        foreach ($triggers as $trigger) {
            echo "<tr>";
            echo "<td>{$trigger['Trigger']}</td>";
            echo "<td>{$trigger['Event']}</td>";
            echo "<td>{$trigger['Table']}</td>";
            echo "<td>" . htmlspecialchars(substr($trigger['Statement'], 0, 100)) . "...</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check for constraints
    echo "<h3>Table Constraints:</h3>";
    $stmt = $pdo->query("SELECT * FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = '$db_name' AND TABLE_NAME = 'admins'");
    $constraints = $stmt->fetchAll();
    
    if (empty($constraints)) {
        echo "<p>No constraints found.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Constraint Name</th><th>Constraint Type</th></tr>";
        
        foreach ($constraints as $constraint) {
            echo "<tr>";
            echo "<td>{$constraint['CONSTRAINT_NAME']}</td>";
            echo "<td>{$constraint['CONSTRAINT_TYPE']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Throwable $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
