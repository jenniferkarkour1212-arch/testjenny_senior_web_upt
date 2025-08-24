<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json');
require_once __DIR__ . '/../db_connection.php';

function sanitizeStr(string $str): string {
    return trim(htmlspecialchars($str, ENT_QUOTES, 'UTF-8'));
}

function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePhone(string $phone): bool {
    $phone = preg_replace('/\s+/', '', $phone);
    return (bool)preg_match('/^(\+961|961|0)?[0-9]{8}$/', $phone);
}

function validateLicensePlate(string $plate): bool {
    return (bool)preg_match('/^[0-9]{1,6}$/', $plate);
}

function validatePassword(string $password): bool {
    return strlen($password) >= 6;
}

function validateName(string $name): bool {
    return strlen($name) >= 2;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$name = sanitizeStr($_POST['name'] ?? '');
$email = sanitizeStr($_POST['email'] ?? '');
$phone = sanitizeStr($_POST['phone'] ?? '');
$licensePlate = sanitizeStr($_POST['licensePlate'] ?? '');
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirmPassword'] ?? '';

// Input validations
if (!$name || !$email || !$phone || !$licensePlate || !$password || !$confirmPassword) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}
if (!validateName($name)) {
    echo json_encode(['success' => false, 'message' => 'Name must be at least 2 characters long']);
    exit;
}
if (!validateEmail($email)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email']);
    exit;
}
if (!validatePhone($phone)) {
    echo json_encode(['success' => false, 'message' => 'Invalid Lebanese phone number']);
    exit;
}
if (!validateLicensePlate($licensePlate)) {
    echo json_encode(['success' => false, 'message' => 'Invalid license plate number']);
    exit;
}
if (!validatePassword($password)) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
    exit;
}
if ($password !== $confirmPassword) {
    echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
    exit;
}

try {
    // Check for existing email
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already registered']);
        exit;
    }

    // Check for existing license plate
    $stmt = $pdo->prepare("SELECT id FROM users WHERE license_plate = ? LIMIT 1");
    $stmt->execute([$licensePlate]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'License plate already registered']);
        exit;
    }

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, phone, license_plate, password, status, active, created_at, updated_at, is_deleted)
        VALUES (?, ?, ?, ?, ?, 'active', 1, NOW(), NOW(), 0)
    ");
    $stmt->execute([$name, $email, $phone, $licensePlate, $hashedPassword]);

    $userId = $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'message' => 'Registration successful! You can now login.',
        'user' => [
            'id' => $userId,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'license_plate' => $licensePlate
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again later.']);
    error_log("Registration error: " . $e->getMessage());
}
?>