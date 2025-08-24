<?php
// Debug registration step by step
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Debugging Registration Step by Step\n";
echo "===================================\n\n";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=parkspace_lebanon", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connected\n\n";
    
    // Test data
    $name = 'Test User';
    $email = 'test' . time() . '@example.com';
    $phone = '03123456';
    $license_plate = '999999';
    $password = 'testpass123';
    
    echo "Test data:\n";
    echo "  Name: $name\n";
    echo "  Email: $email\n";
    echo "  Phone: $phone\n";
    echo "  License Plate: $license_plate\n";
    echo "  Password: $password\n\n";
    
    // Step 1: Check if users table exists
    echo "Step 1: Checking if users table exists...\n";
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Users table exists\n";
    } else {
        echo "❌ Users table does not exist\n";
        exit;
    }
    
    // Step 2: Check table structure
    echo "\nStep 2: Checking table structure...\n";
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Columns found:\n";
    foreach ($columns as $column) {
        echo "  - {$column['Field']} ({$column['Type']})\n";
    }
    
    // Step 3: Check if email exists
    echo "\nStep 3: Checking if email exists...\n";
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo "❌ Email already exists\n";
    } else {
        echo "✅ Email is available\n";
    }
    
    // Step 4: Check if license plate exists
    echo "\nStep 4: Checking if license plate exists...\n";
    $stmt = $pdo->prepare("SELECT id FROM users WHERE license_plate = ?");
    $stmt->execute([$license_plate]);
    if ($stmt->fetch()) {
        echo "❌ License plate already exists\n";
    } else {
        echo "✅ License plate is available\n";
    }
    
    // Step 5: Try to insert
    echo "\nStep 5: Trying to insert user...\n";
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Build the INSERT query based on available columns
    $columnNames = array_column($columns, 'Field');
    echo "Available columns: " . implode(', ', $columnNames) . "\n";
    
    // Try the insert with the columns we know exist
    $insertColumns = ['name', 'email', 'phone', 'license_plate', 'password'];
    $insertValues = [$name, $email, $phone, $license_plate, $hashed_password];
    
    // Add active and created_at if they exist
    if (in_array('active', $columnNames)) {
        $insertColumns[] = 'active';
        $insertValues[] = 1;
    }
    if (in_array('created_at', $columnNames)) {
        $insertColumns[] = 'created_at';
        $insertValues[] = date('Y-m-d H:i:s');
    }
    
    $placeholders = str_repeat('?,', count($insertValues) - 1) . '?';
    $sql = "INSERT INTO users (" . implode(', ', $insertColumns) . ") VALUES ($placeholders)";
    
    echo "SQL: $sql\n";
    echo "Values: " . implode(', ', $insertValues) . "\n";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute($insertValues);
    
    if ($result) {
        echo "✅ User inserted successfully!\n";
        echo "User ID: " . $pdo->lastInsertId() . "\n";
    } else {
        echo "❌ Failed to insert user\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ General error: " . $e->getMessage() . "\n";
}
?>
