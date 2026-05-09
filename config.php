<?php
// config.php


// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Empty for XAMPP, 'root' for MAMP
define('DB_NAME', 'craigslist_malaysia');
define('DB_PORT', 3307); // 3306 for XAMPP, 8889 for MAMP

// Site configuration
define('SITE_URL', 'http://localhost/craigslist-malaysia/');
define('SITE_NAME', 'Craiglist Malaysia');

// Create connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    
    if ($conn->connect_error) {
        // Try without port (for socket connection)
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            throw new Exception("Database connection failed: " . $conn->connect_error);
        }
    }
    
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    // Create database if doesn't exist
    $temp_conn = new mysqli(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
    if ($temp_conn->connect_error) {
        die("Cannot connect to MySQL server. Please check your database configuration.");
    }
    
    // Create database
    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
    if ($temp_conn->query($sql) === TRUE) {
        $temp_conn->select_db(DB_NAME);
        $conn = $temp_conn;
        
        // Check if tables exist
        $result = $conn->query("SHOW TABLES");
        if ($result->num_rows == 0) {
            echo "<div style='padding: 20px; background: #f8d7da; color: #721c24; border-radius: 5px; margin: 20px;'>
                    Database created but no tables found. Please import the SQL file.
                  </div>";
        }
        
        $conn->set_charset("utf8mb4");
    } else {
        die("Error creating database: " . $temp_conn->error);
    }
}

// Check if user is logged in
$logged_in = isset($_SESSION['user_id']);
$user_data = [];

if ($logged_in) {
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT username, email, full_name, phone FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
    }
    $stmt->close();
}
?>