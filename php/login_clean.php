<?php
// login_clean.php - Clean version
define('INCLUDED_FROM_OTHER_FILE', true);

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

session_start();
include 'config.php';

// Disable any output buffering and error display
ini_set('display_errors', 0);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate database connection
        if (!isset($pdo) || !$pdo) {
            if (isset($GLOBALS['pdo']) && $GLOBALS['pdo']) {
                $pdo = $GLOBALS['pdo'];
            } else {
                throw new Exception('Database connection not available');
            }
        }
        
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Email and password are required']);
            exit;
        }
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email format']);
            exit;
        }
        
        // Check admin credentials first
        $adminStmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? AND status = 'active'");
        $adminStmt->execute([$email]);
        $admin = $adminStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($admin && password_verify($password, $admin['password'])) {
            // Update last login time
            $updateStmt = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
            $updateStmt->execute([$admin['id']]);
            
            $_SESSION['user'] = [
                'id' => $admin['id'],
                'name' => $admin['username'],
                'email' => $admin['email'],
                'role' => $admin['role'],
                'is_admin' => true
            ];
            
            echo json_encode([
                'success' => true, 
                'message' => 'Admin login successful', 
                'user' => $_SESSION['user']
            ]);
            exit;
        }
        
        // Check regular user
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            // Update last login time
            $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $updateStmt->execute([$user['id']]);
            
            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'phone' => $user['phone'],
                'license_plate' => $user['license_plate'],
                'is_admin' => false
            ];
            
            echo json_encode([
                'success' => true, 
                'message' => 'Login successful', 
                'user' => $_SESSION['user']
            ]);
            exit;
        } else {
            if (!$user) {
                echo json_encode(['success' => false, 'message' => 'No account found with this email address']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid password']);
            }
            exit;
        }
        
    } catch (PDOException $e) {
        error_log("Login PDO error: " . $e->getMessage());
        if (strpos($e->getMessage(), 'Table') !== false && strpos($e->getMessage(), 'doesn\'t exist') !== false) {
            echo json_encode(['success' => false, 'message' => 'Database not set up. Please run setup_database.php first.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error occurred. Please try again.']);
        }
        exit;
    } catch (Exception $e) {
        error_log("Login general error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Login failed: ' . $e->getMessage()]);
        exit;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}
?>

