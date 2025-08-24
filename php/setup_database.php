<?php
// setup_database.php - Database setup script
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>ParkSpace Lebanon - Database Setup</h1>";

try {
    // Database connection
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "parkspace_lebanon";
    
    // Create connection without database first
    $pdo = new PDO("mysql:host=$servername", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✅ Connected to MySQL server</p>";
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p>✅ Database '$dbname' created/verified</p>";
    
    // Select the database
    $pdo->exec("USE `$dbname`");
    
    // Create users table
    $sql = "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(100) UNIQUE NOT NULL,
        `phone` VARCHAR(20) NOT NULL,
        `license_plate` VARCHAR(20) NOT NULL,
        `password` VARCHAR(255) NOT NULL,
        `registration_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `last_login` TIMESTAMP NULL,
        `status` ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "<p>✅ Users table created/verified</p>";
    
    // Create admins table
    $sql = "CREATE TABLE IF NOT EXISTS `admins` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) UNIQUE NOT NULL,
        `email` VARCHAR(100) UNIQUE NOT NULL,
        `password` VARCHAR(255) NOT NULL,
        `role` ENUM('super_admin', 'admin', 'moderator') DEFAULT 'admin',
        `status` ENUM('active', 'inactive') DEFAULT 'active',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `last_login` TIMESTAMP NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "<p>✅ Admins table created/verified</p>";
    
    // Create parking_spots table
    $sql = "CREATE TABLE IF NOT EXISTS `parking_spots` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `spot_number` VARCHAR(10) UNIQUE NOT NULL,
        `status` ENUM('available', 'occupied', 'reserved', 'maintenance') DEFAULT 'available',
        `spot_type` ENUM('regular', 'premium', 'disabled', 'electric') DEFAULT 'regular',
        `hourly_rate` DECIMAL(8,2) DEFAULT 5.00,
        `current_user_id` INT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (current_user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "<p>✅ Parking spots table created/verified</p>";
    
    // Create reservations table
    $sql = "CREATE TABLE IF NOT EXISTS `reservations` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `spot_number` VARCHAR(10) NOT NULL,
        `start_time` DATETIME NOT NULL,
        `end_time` DATETIME NULL,
        `total_amount` DECIMAL(10,2) NULL,
        `status` ENUM('active', 'completed', 'cancelled', 'expired') DEFAULT 'active',
        `payment_status` ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX(user_id),
        INDEX(spot_number),
        INDEX(status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "<p>✅ Reservations table created/verified</p>";
    
    // Insert default admin user
    $adminEmail = 'admin33@gmail.com';
    $adminPassword = password_hash('admin@123', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
    $stmt->execute([$adminEmail]);
    
    if (!$stmt->fetch()) {
        $sql = "INSERT INTO admins (username, email, password, role) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['admin', $adminEmail, $adminPassword, 'super_admin']);
        echo "<p>✅ Default admin user created (admin33@gmail.com / admin@123)</p>";
    } else {
        echo "<p>ℹ️ Admin user already exists</p>";
    }
    
    // Populate parking spots with default data
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM parking_spots");
    $stmt->execute();
    $spotCount = $stmt->fetchColumn();
    
    if ($spotCount == 0) {
        // Insert default parking spots
        for ($i = 1; $i <= 100; $i++) {
            $type = ($i <= 10) ? 'premium' : (($i <= 20) ? 'disabled' : 'regular');
            $rate = ($type == 'premium') ? 10.00 : (($type == 'disabled') ? 3.00 : 5.00);
            
            $sql = "INSERT INTO parking_spots (spot_number, spot_type, hourly_rate) VALUES (?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([sprintf("A%02d", $i), $type, $rate]);
        }
        echo "<p>✅ 100 default parking spots created</p>";
    } else {
        echo "<p>ℹ️ Parking spots already exist ($spotCount spots)</p>";
    }
    
    // Create indexes for better performance
    $indexes = [
        "CREATE INDEX IF NOT EXISTS idx_users_email ON users(email)",
        "CREATE INDEX IF NOT EXISTS idx_users_phone ON users(phone)",
        "CREATE INDEX IF NOT EXISTS idx_users_license ON users(license_plate)",
        "CREATE INDEX IF NOT EXISTS idx_reservations_user ON reservations(user_id)",
        "CREATE INDEX IF NOT EXISTS idx_reservations_spot ON reservations(spot_number)",
        "CREATE INDEX IF NOT EXISTS idx_reservations_status ON reservations(status)",
        "CREATE INDEX IF NOT EXISTS idx_parking_spots_status ON parking_spots(status)",
        "CREATE INDEX IF NOT EXISTS idx_parking_spots_type ON parking_spots(spot_type)"
    ];
    
    foreach ($indexes as $index) {
        try {
            $pdo->exec($index);
        } catch (Exception $e) {
            // Index might already exist, continue
        }
    }
    echo "<p>✅ Database indexes created/verified</p>";
    
    echo "<h2>🎉 Database setup completed successfully!</h2>";
    echo "<p><strong>Database:</strong> $dbname</p>";
    echo "<p><strong>Tables created:</strong> users, admins, parking_spots, reservations</p>";
    echo "<p><strong>Default admin:</strong> admin33@gmail.com / admin@123</p>";
    echo "<p><strong>Parking spots:</strong> 100 spots (10 premium, 10 disabled, 80 regular)</p>";
    echo "<br><p><a href='login.html' style='background:#007bff;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>Go to Login Page</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Database Error: " . $e->getMessage() . "</p>";
    echo "<p>Please make sure:</p>";
    echo "<ul>";
    echo "<li>XAMPP is running</li>";
    echo "<li>MySQL service is started</li>";
    echo "<li>Database credentials are correct</li>";
    echo "</ul>";
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
