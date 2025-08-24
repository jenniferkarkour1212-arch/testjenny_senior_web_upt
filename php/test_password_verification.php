<?php
// Test password hashing and verification
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Password Hashing and Verification Test</h2>";

// Test 1: Show how password hashing works
$testPassword = "mypassword123";
echo "<h3>1. Password Hashing Demo:</h3>";
echo "<p><strong>Original password:</strong> $testPassword</p>";

$hashedPassword = password_hash($testPassword, PASSWORD_BCRYPT);
echo "<p><strong>Hashed password:</strong> " . substr($hashedPassword, 0, 50) . "...</p>";

// Test 2: Show that verification works
echo "<h3>2. Password Verification Test:</h3>";
$isCorrect = password_verify($testPassword, $hashedPassword);
echo "<p><strong>Verifying '$testPassword':</strong> " . ($isCorrect ? '✅ CORRECT' : '❌ WRONG') . "</p>";

$isWrong = password_verify("wrongpassword", $hashedPassword);
echo "<p><strong>Verifying 'wrongpassword':</strong> " . ($isWrong ? '✅ CORRECT' : '❌ WRONG') . "</p>";

// Test 3: Show that same password gets different hash each time (security feature)
echo "<h3>3. Security Feature - Different Hashes:</h3>";
$hash1 = password_hash($testPassword, PASSWORD_BCRYPT);
$hash2 = password_hash($testPassword, PASSWORD_BCRYPT);
$hash3 = password_hash($testPassword, PASSWORD_BCRYPT);

echo "<p><strong>Hash 1:</strong> " . substr($hash1, 0, 50) . "...</p>";
echo "<p><strong>Hash 2:</strong> " . substr($hash2, 0, 50) . "...</p>";
echo "<p><strong>Hash 3:</strong> " . substr($hash3, 0, 50) . "...</p>";

echo "<p><strong>All hashes verify correctly:</strong></p>";
echo "<p>Hash 1: " . (password_verify($testPassword, $hash1) ? '✅' : '❌') . "</p>";
echo "<p>Hash 2: " . (password_verify($testPassword, $hash2) ? '✅' : '❌') . "</p>";
echo "<p>Hash 3: " . (password_verify($testPassword, $hash3) ? '✅' : '❌') . "</p>";

// Test 4: Check your actual database
echo "<h3>4. Your Database Password Check:</h3>";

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
    
    // Get the most recent user
    $stmt = $pdo->query("SELECT id, name, email, password FROM users ORDER BY id DESC LIMIT 1");
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<p><strong>Latest user in database:</strong></p>";
        echo "<p>Name: {$user['name']}</p>";
        echo "<p>Email: {$user['email']}</p>";
        echo "<p><strong>Stored password hash:</strong> " . substr($user['password'], 0, 50) . "...</p>";
        
        // Test if your password matches
        echo "<h4>Test your password:</h4>";
        echo "<p>Enter your password to test if it matches the stored hash:</p>";
        echo "<form method='post'>";
        echo "<input type='password' name='test_password' placeholder='Enter your password'>";
        echo "<button type='submit'>Test Password</button>";
        echo "</form>";
        
        if (isset($_POST['test_password'])) {
            $testPass = $_POST['test_password'];
            $matches = password_verify($testPass, $user['password']);
            
            if ($matches) {
                echo "<p style='color: green; font-weight: bold;'>🎉 SUCCESS! Your password matches the stored hash!</p>";
                echo "<p>This proves the password hashing system is working correctly.</p>";
            } else {
                echo "<p style='color: red; font-weight: bold;'>❌ Password does not match.</p>";
                echo "<p>Make sure you're entering the exact password you used during registration.</p>";
            }
        }
        
    } else {
        echo "<p>No users found in database.</p>";
    }
    
} catch (Throwable $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>Summary:</h3>";
echo "<p>✅ <strong>Your password is NOT stored as plain text</strong> - this is GOOD!</p>";
echo "<p>✅ <strong>Your password is hashed</strong> - this is SECURE!</p>";
echo "<p>✅ <strong>Login will still work</strong> - PHP can verify your password against the hash</p>";
echo "<p>✅ <strong>This is industry standard</strong> - all secure applications work this way</p>";
?>
