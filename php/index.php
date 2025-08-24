<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParkSpace Lebanon - Setup & Login</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            color: white;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            text-align: center;
        }
        h1 {
            font-size: 3em;
            margin-bottom: 20px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        .subtitle {
            font-size: 1.2em;
            margin-bottom: 40px;
            opacity: 0.9;
        }
        .setup-steps {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            margin: 30px 0;
            text-align: left;
        }
        .step {
            margin: 20px 0;
            padding: 15px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            border-left: 4px solid #4ecdc4;
        }
        .step-number {
            background: #4ecdc4;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-weight: bold;
        }
        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #ff6b6b, #4ecdc4);
            color: white;
            padding: 15px 30px;
            text-decoration: none;
            border-radius: 25px;
            margin: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
        }
        .btn-primary {
            background: linear-gradient(135deg, #4ecdc4, #44a08d);
        }
        .btn-success {
            background: linear-gradient(135deg, #2ed573, #1e90ff);
        }
        .status {
            padding: 10px 20px;
            border-radius: 10px;
            margin: 10px 0;
            font-weight: 600;
        }
        .status.info {
            background: rgba(52, 152, 219, 0.2);
            border: 1px solid #3498db;
        }
        .status.warning {
            background: rgba(243, 156, 18, 0.2);
            border: 1px solid #f39c12;
        }
        .status.success {
            background: rgba(46, 213, 115, 0.2);
            border: 1px solid #2ed573;
        }
        .logo {
            font-size: 4em;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">🚗</div>
        <h1>ParkSpace Lebanon</h1>
        <p class="subtitle">Premium Parking Management System</p>
        
        <div class="status info">
            <strong>⚠️ IMPORTANT:</strong> Before using the system, you need to set up the database first!
        </div>
        
        <div class="setup-steps">
            <h2>📋 Setup Instructions</h2>
            
            <div class="step">
                <span class="step-number">1</span>
                <strong>Start XAMPP</strong><br>
                Make sure Apache and MySQL services are running in XAMPP Control Panel
            </div>
            
            <div class="step">
                <span class="step-number">2</span>
                <strong>Test Database Connection</strong><br>
                Verify that MySQL is working and can create databases
            </div>
            
            <div class="step">
                <span class="step-number">3</span>
                <strong>Setup Database</strong><br>
                Create all necessary tables and populate with initial data
            </div>
            
            <div class="step">
                <span class="step-number">4</span>
                <strong>Test System</strong><br>
                Try registration and login to ensure everything works
            </div>
        </div>
        
        <div class="status warning">
            <strong>🔧 Database Setup Required</strong><br>
            The registration and login system won't work until you complete the database setup.
        </div>
        
        <div style="margin: 30px 0;">
            <a href="test_connection.php" class="btn btn-primary">🔍 Test Database Connection</a>
            <a href="setup_database.php" class="btn btn-success">⚙️ Setup Database</a>
        </div>
        
        <div style="margin: 30px 0;">
            <a href="test_registration.php" class="btn btn-primary">🧪 Test Registration System</a>
            <a href="debug_password.html" class="btn btn-primary">🔐 Debug Password Confirmation</a>
        </div>
        
        <div style="margin: 30px 0;">
            <a href="login.html" class="btn">🚪 Go to Login Page</a>
            <a href="welcome.html" class="btn">🏠 Welcome Page</a>
        </div>
        
        <div class="status success">
            <strong>✅ After Setup:</strong><br>
            You'll be able to register new users, login with existing accounts, and use the admin panel.
        </div>
        
        <div style="margin-top: 40px; opacity: 0.8; font-size: 0.9em;">
            <p><strong>Default Admin Account:</strong> admin33@gmail.com / admin@123</p>
            <p><strong>System Features:</strong> User Registration, Login, Parking Management, Admin Panel</p>
        </div>
    </div>
</body>
</html>
