<?php
// Remove the problematic triggers that reference non-existent 'active' column
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Removing Problematic Triggers</h2>";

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
    
    // Remove the problematic triggers
    $triggers_to_remove = [
        'trg_admins_bi_mirror_activation',
        'trg_admins_bu_mirror_activation'
    ];
    
    foreach ($triggers_to_remove as $trigger) {
        try {
            $pdo->exec("DROP TRIGGER IF EXISTS `$trigger`");
            echo "<p style='color: green;'>✅ Removed trigger: $trigger</p>";
        } catch (Exception $e) {
            echo "<p style='color: orange;'>⚠️ Could not remove trigger $trigger: " . $e->getMessage() . "</p>";
        }
    }
    
    // Verify triggers are removed
    echo "<h3>Remaining Triggers:</h3>";
    $stmt = $pdo->query("SHOW TRIGGERS");
    $triggers = $stmt->fetchAll();
    
    if (empty($triggers)) {
        echo "<p>No triggers found.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Trigger</th><th>Event</th><th>Table</th></tr>";
        
        foreach ($triggers as $trigger) {
            echo "<tr>";
            echo "<td>{$trigger['Trigger']}</td>";
            echo "<td>{$trigger['Event']}</td>";
            echo "<td>{$trigger['Table']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<p style='color: green; font-weight: bold;'>🎉 Triggers removed successfully! Now try logging in again.</p>";
    
} catch (Throwable $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>




