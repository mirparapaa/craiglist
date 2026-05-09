<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$dbname = 'craigslist_malaysia';
$username = 'root';
$password = '';

try {
    $conn = new mysqli($host, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    echo "✅ Database connected successfully!<br>";
    
    // Test query
    $sql = "SELECT * FROM users";
    $result = $conn->query($sql);
    
    echo "Total users: " . $result->num_rows . "<br><br>";
    
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            echo "ID: " . $row["id"] . " - Username: " . $row["username"] . "<br>";
        }
    }
    
    $conn->close();
    
} catch(Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>