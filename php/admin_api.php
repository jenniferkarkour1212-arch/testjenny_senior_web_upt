<?php
// admin_api.php - Fixed version
error_reporting(E_ALL);
ini_set('display_errors', 0);
// Prevent config from sending headers/output on include
if (!defined('INCLUDED_FROM_OTHER_FILE')) {
    define('INCLUDED_FROM_OTHER_FILE', true);
}
require_once 'config.php';
// Ensure a clean output buffer to avoid stray output breaking JSON
while (ob_get_level() > 0) { ob_end_clean(); }
ob_start();

// CORS + preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if (!headers_sent()) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
    }
    exit(0);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

$pdo = getDBConnection();

switch ($method) {
    case 'POST':
        handlePOST($pdo, $action);
        break;
    case 'GET':
        handleGET($pdo, $action);
        break;
    case 'PUT':
        handlePUT($pdo, $action);
        break;
    case 'DELETE':
        handleDELETE($pdo, $action);
        break;
    default:
        sendError('Method not allowed', 405);
}

function handlePOST($pdo, $action) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'login':
            loginAdmin($pdo, $data);
            break;
        case 'add_admin':
            addAdmin($pdo, $data);
            break;
        default:
            sendError('Invalid action');
    }
}

function handleGET($pdo, $action) {
    switch ($action) {
        case 'admins':
            getAdmins($pdo);
            break;
        case 'users':
            getUsers($pdo);
            break;
        case 'reservations':
            getReservations($pdo);
            break;
        case 'parking_spots':
            getParkingSpots($pdo);
            break;
        case 'stats':
            getDashboardStats($pdo);
            break;
        default:
            sendError('Invalid action');
    }
}

function handlePUT($pdo, $action) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'admin_status':
            updateAdminStatus($pdo, $data);
            break;
        case 'admin_role':
            updateAdminRole($pdo, $data);
            break;
        case 'admin_password':
            updateAdminPassword($pdo, $data);
            break;
        case 'parking_spot':
            updateParkingSpot($pdo, $data);
            break;
        default:
            sendError('Invalid action');
    }
}

function handleDELETE($pdo, $action) {
    switch ($action) {
        case 'admin':
            deleteAdmin($pdo, $_GET['id']);
            break;
        case 'user':
            deleteUser($pdo, $_GET['id']);
            break;
        default:
            sendError('Invalid action');
    }
}

// Admin login
function loginAdmin($pdo, $data) {
    if (empty($data['email']) || empty($data['password'])) {
        sendError('Email and password are required');
    }
    
    try {
        // Check database admins first
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? AND status = 'active'");
        $stmt->execute([strtolower(trim($data['email']))]);
        $admin = $stmt->fetch();
        
        if ($admin) {
            // Check if password matches (plain text comparison for now)
            if ($data['password'] === $admin['password']) {
                // Remove password from response
                unset($admin['password']);
                
                // Add additional fields for compatibility
                $admin['isAdmin'] = true;
                $admin['loginTime'] = date('c');
                $admin['active'] = ($admin['status'] === 'active');
                
                // Map role field if it exists
                if (isset($admin['role'])) {
                    $admin['role'] = $admin['role'];
                } else {
                    $admin['role'] = 'admin'; // Default role
                }
                
                // Ensure we have all required fields
                if (!isset($admin['name'])) {
                    $admin['name'] = $admin['username'] ?? 'Unknown Admin';
                }
                
                sendResponse($admin);
            }
        }
        
        // If no database match, check hardcoded fallback (for backward compatibility)
        if ($data['email'] === 'admin33@gmail.com' && $data['password'] === 'admin123') {
            sendResponse([
                'id' => 'admin',
                'name' => 'Super Administrator',
                'email' => 'admin33@gmail.com',
                'role' => 'superAdmin',
                'active' => true,
                'isAdmin' => true,
                'loginTime' => date('c')
            ]);
        }
        
    } catch (PDOException $e) {
        error_log("Admin table error: " . $e->getMessage());
        sendError('Database error during login', 500);
    }
    
    sendError('Invalid credentials', 401);
}

// Get dashboard stats
function getDashboardStats($pdo) {
    $stats = [
        'totalUsers' => 0,
        'totalAdmins' => 1, // At least the hardcoded admin
        'totalReservations' => 0,
        'totalSpots' => 100, // Default
        'occupiedSpots' => 0,
        'revenue' => 0
    ];
    
    try {
        // Get user count
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE is_deleted = 0");
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['totalUsers'] = $result['count'] ?? 0;
        
        // Get admin count
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM admins WHERE active = 1");
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['totalAdmins'] = ($result['count'] ?? 0) + 1; // +1 for hardcoded admin
        
        // Get reservation count
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM reservations");
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['totalReservations'] = $result['count'] ?? 0;
        
        // Get parking spots info
        $stmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) as occupied FROM parking_spots");
        $stmt->execute();
        $result = $stmt->fetch();
        if ($result) {
            $stats['totalSpots'] = $result['total'] ?? 100;
            $stats['occupiedSpots'] = $result['occupied'] ?? 0;
        }
        
        // Get revenue (example calculation)
        $stmt = $pdo->prepare("SELECT SUM(total_amount) as revenue FROM reservations WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['revenue'] = $result['revenue'] ?? 0;
        
    } catch (PDOException $e) {
        // Tables might not exist, return default stats
        error_log("Stats query error: " . $e->getMessage());
    }
    
    sendResponse($stats);
}

// Get all admins
function getAdmins($pdo) {
    try {
        // Get admins from database
        $stmt = $pdo->prepare("SELECT id, name, email, role, status, created_at FROM admins ORDER BY created_at DESC");
        $stmt->execute();
        $dbAdmins = $stmt->fetchAll();
        
        // Transform the data to match expected format
        $admins = [];
        foreach ($dbAdmins as $admin) {
            $admins[] = [
                'id' => $admin['id'],
                'name' => $admin['name'] ?? $admin['username'] ?? 'Unknown Admin',
                'email' => $admin['email'],
                'role' => $admin['role'] ?? 'admin',
                'active' => ($admin['status'] === 'active'),
                'created_at' => $admin['created_at']
            ];
        }
        
        sendResponse($admins);
        
    } catch (PDOException $e) {
        error_log("Admins table error: " . $e->getMessage());
        sendError('Failed to fetch admins', 500);
    }
}

// Add new admin
function addAdmin($pdo, $data) {
    if (empty($data['name']) || empty($data['email']) || empty($data['password'])) {
        sendError('Name, email, and password are required');
    }
    
    try {
        // Check if admins table exists, create if not
        $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(50) DEFAULT 'admin',
            active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
        $stmt->execute([strtolower(trim($data['email']))]);
        if ($stmt->fetch()) {
            sendError('Email already exists');
        }
        
        $stmt = $pdo->prepare("INSERT INTO admins (name, email, password, role, active) VALUES (?, ?, ?, ?, 1)");
        $success = $stmt->execute([
            trim($data['name']),
            strtolower(trim($data['email'])),
            hashPassword($data['password']),
            $data['role'] ?? 'admin'
        ]);
        
        if ($success) {
            sendResponse(['message' => 'Admin added successfully', 'id' => $pdo->lastInsertId()]);
        } else {
            sendError('Failed to add admin', 500);
        }
    } catch (PDOException $e) {
        error_log("Add admin error: " . $e->getMessage());
        sendError('Database error: ' . $e->getMessage(), 500);
    }
}

// Update admin status
function updateAdminStatus($pdo, $data) {
    if (empty($data['id']) || $data['id'] === 'admin') {
        sendError('Cannot modify super administrator');
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE admins SET active = ? WHERE id = ?");
        $success = $stmt->execute([$data['active'] ? 1 : 0, $data['id']]);
        
        if ($success) {
            sendResponse(['message' => 'Admin status updated']);
        } else {
            sendError('Failed to update admin status', 500);
        }
    } catch (PDOException $e) {
        sendError('Database error: ' . $e->getMessage(), 500);
    }
}

// Update admin role
function updateAdminRole($pdo, $data) {
    if (empty($data['id']) || empty($data['role']) || $data['id'] === 'admin') {
        sendError('Cannot modify super administrator or invalid data');
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE admins SET role = ? WHERE id = ?");
        $success = $stmt->execute([$data['role'], $data['id']]);
        
        if ($success) {
            sendResponse(['message' => 'Admin role updated']);
        } else {
            sendError('Failed to update admin role', 500);
        }
    } catch (PDOException $e) {
        sendError('Database error: ' . $e->getMessage(), 500);
    }
}

// Update admin password
function updateAdminPassword($pdo, $data) {
    if (empty($data['id']) || empty($data['password']) || $data['id'] === 'admin') {
        sendError('Cannot modify super administrator password');
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
        $success = $stmt->execute([hashPassword($data['password']), $data['id']]);
        
        if ($success) {
            sendResponse(['message' => 'Password updated']);
        } else {
            sendError('Failed to update password', 500);
        }
    } catch (PDOException $e) {
        sendError('Database error: ' . $e->getMessage(), 500);
    }
}

// Delete admin
function deleteAdmin($pdo, $id) {
    if (empty($id) || $id === 'admin') {
        sendError('Cannot delete super administrator');
    }
    
    try {
        $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
        $success = $stmt->execute([$id]);
        
        if ($success) {
            sendResponse(['message' => 'Admin deleted']);
        } else {
            sendError('Failed to delete admin', 500);
        }
    } catch (PDOException $e) {
        sendError('Database error: ' . $e->getMessage(), 500);
    }
}

// Get all users
function getUsers($pdo) {
    try {
        // Align with current users schema
        $stmt = $pdo->prepare("SELECT id, name, email, phone, license_plate, created_at FROM users ORDER BY created_at DESC");
        $stmt->execute();
        $users = $stmt->fetchAll();
        sendResponse($users);
    } catch (PDOException $e) {
        error_log("Get users error: " . $e->getMessage());
        sendResponse([]); // Return empty array if table doesn't exist
    }
}

// Delete user
function deleteUser($pdo, $id) {
    if (empty($id)) {
        sendError('User ID is required');
    }
    
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $success = $stmt->execute([$id]);
        
        if ($success) {
            sendResponse(['message' => 'User deleted']);
        } else {
            sendError('Failed to delete user', 500);
        }
    } catch (PDOException $e) {
        sendError('Database error: ' . $e->getMessage(), 500);
    }
}

// Get reservations
function getReservations($pdo) {
    try {
        // First check if reservations table exists
        $stmt = $pdo->prepare("SHOW TABLES LIKE 'reservations'");
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            // Create reservations table
            $pdo->exec("CREATE TABLE reservations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT,
                spot_number VARCHAR(10),
                start_time DATETIME,
                end_time DATETIME,
                total_amount DECIMAL(10,2),
                status VARCHAR(20) DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX(user_id)
            )");
        }
        
        $stmt = $pdo->prepare("
            SELECT r.*, u.name as user_name, u.email as user_email 
            FROM reservations r 
            LEFT JOIN users u ON r.user_id = u.id 
            ORDER BY r.created_at DESC
        ");
        $stmt->execute();
        $reservations = $stmt->fetchAll();
        sendResponse($reservations);
        
    } catch (PDOException $e) {
        error_log("Reservations error: " . $e->getMessage());
        sendResponse([]);
    }
}

// Get parking spots
function getParkingSpots($pdo) {
    try {
        // Check if parking_spots table exists
        $stmt = $pdo->prepare("SHOW TABLES LIKE 'parking_spots'");
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            // Create parking spots table and populate with default data
            $pdo->exec("CREATE TABLE parking_spots (
                id INT AUTO_INCREMENT PRIMARY KEY,
                spot_number VARCHAR(10) UNIQUE NOT NULL,
                status VARCHAR(20) DEFAULT 'available',
                spot_type VARCHAR(20) DEFAULT 'regular',
                hourly_rate DECIMAL(8,2) DEFAULT 5.00,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
            
            // Insert default parking spots
            for ($i = 1; $i <= 100; $i++) {
                $type = ($i <= 10) ? 'premium' : (($i <= 20) ? 'disabled' : 'regular');
                $rate = ($type == 'premium') ? 10.00 : (($type == 'disabled') ? 3.00 : 5.00);
                
                $pdo->prepare("INSERT INTO parking_spots (spot_number, spot_type, hourly_rate) VALUES (?, ?, ?)")
                    ->execute([sprintf("A%02d", $i), $type, $rate]);
            }
        }
        
        $stmt = $pdo->prepare("SELECT * FROM parking_spots ORDER BY spot_number ASC");
        $stmt->execute();
        $spots = $stmt->fetchAll();
        sendResponse($spots);
        
    } catch (PDOException $e) {
        error_log("Parking spots error: " . $e->getMessage());
        sendResponse([]);
    }
}

// Update parking spot
function updateParkingSpot($pdo, $data) {
    if (empty($data['id'])) {
        sendError('Parking spot ID is required');
    }
    
    try {
        $updates = [];
        $values = [];
        
        if (isset($data['status'])) {
            $updates[] = "status = ?";
            $values[] = $data['status'];
        }
        
        if (isset($data['hourly_rate'])) {
            $updates[] = "hourly_rate = ?";
            $values[] = $data['hourly_rate'];
        }
        
        if (isset($data['spot_type'])) {
            $updates[] = "spot_type = ?";
            $values[] = $data['spot_type'];
        }
        
        if (empty($updates)) {
            sendError('No fields to update');
        }
        
        $values[] = $data['id'];
        
        $sql = "UPDATE parking_spots SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $success = $stmt->execute($values);
        
        if ($success) {
            sendResponse(['message' => 'Parking spot updated successfully']);
        } else {
            sendError('Failed to update parking spot', 500);
        }
        
    } catch (PDOException $e) {
        sendError('Database error: ' . $e->getMessage(), 500);
    }
}
// Intentionally no closing PHP tag to avoid stray output