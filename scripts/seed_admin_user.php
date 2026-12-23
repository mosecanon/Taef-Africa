<?php
/**
 * Seed the first super admin user into the MySQL admin_users table
 * 
 * Usage: php scripts/seed_admin_user.php
 * 
 * This uses the MySQL credentials configured in .htaccess:
 *   DB_NAME=acegqjbb_taef
 *   DB_USER=acegqjbb_taef_user  
 *   DB_PASS=admin123
 */

// MySQL connection using known cPanel credentials
$host = 'localhost';
$port = '3306';
$dbName = 'acegqjbb_taef';
$dbUser = 'acegqjbb_taef_user';
$dbPass = 'admin123';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbName",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    
    // Hash the password admin123
    $passwordHash = password_hash('admin123', PASSWORD_DEFAULT);
    
    // Insert the first super admin user: mosecanon@taef.africa
    $stmt = $pdo->prepare(
        "INSERT INTO `admin_users` (`username`, `email`, `password_hash`, `role`) 
         VALUES (?, ?, ?, 'superadmin')"
    );
    $stmt->execute(['mosecanon', 'mosecanon@taef.africa', $passwordHash]);
    
    echo "✅ Super admin user created successfully!\n";
    echo "Username: mosecanon\n";
    echo "Email: mosecanon@taef.africa\n";
    echo "Role: superadmin\n";
    echo "Password (plaintext): admin123\n";
    echo "Password (hashed in DB): {$passwordHash}\n";
    
} catch (PDOException $e) {
    echo "❌ Database Error: " . $e->getMessage() . "\n";
    echo "Ensure MySQL is running and the .htaccess env vars are correct.\n";
    exit(1);
}