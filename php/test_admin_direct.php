<?php
// Test admin login directly
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing Admin Login Endpoint Directly\n";
echo "=====================================\n\n";

// Simulate POST data
$_POST['email'] = 'admin33@gmail.com';
$_POST['password'] = 'admin@123';
$_SERVER['REQUEST_METHOD'] = 'POST';

// Capture output
ob_start();

// Include the login script
include 'login.php';

// Get the output
$output = ob_get_clean();

echo "Raw Output:\n";
echo "===========\n";
echo $output . "\n\n";

echo "Output Length: " . strlen($output) . "\n";
echo "Is Valid JSON: " . (json_decode($output) !== null ? 'Yes' : 'No') . "\n";

if (json_decode($output) === null) {
    echo "JSON Error: " . json_last_error_msg() . "\n";
}

echo "\nHeaders that would be sent:\n";
echo "==========================\n";
// Note: headers_list() only works if headers haven't been sent yet
// So we'll check what headers login.php is trying to send
?>

