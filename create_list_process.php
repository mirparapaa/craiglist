<?php
session_start();
$host = "localhost";
$user = "root";      // change if needed
$pass = "";          // change if needed
$db = "craigslist";  // your database

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Sanitize inputs
function sanitize($data, $conn) {
    return mysqli_real_escape_string($conn, trim($data));
}

$title       = sanitize($_POST['posting_title'], $conn);
$price       = sanitize($_POST['price'], $conn);
$price_type  = sanitize($_POST['price_type'], $conn);
$city        = sanitize($_POST['city'], $conn);
$delivery    = isset($_POST['delivery']) ? sanitize($_POST['delivery'], $conn) : 'yes';
$email       = sanitize($_POST['email'], $conn);
$phone       = sanitize($_POST['phone'], $conn);
$show_number = isset($_POST['show_number']) ? sanitize($_POST['show_number'], $conn) : 'yes';
$category    = sanitize($_POST['category'], $conn);
$description = sanitize($_POST['description'], $conn);
$size        = sanitize($_POST['size'], $conn);
$condition   = sanitize($_POST['condition'], $conn);

// Handle images
$uploadedImages = [];
if (!empty($_FILES['images']['name'][0])) {
    $total = count($_FILES['images']['name']);
    for ($i = 0; $i < $total; $i++) {
        $tmpFile = $_FILES['images']['tmp_name'][$i];
        $fileName = time() . '_' . basename($_FILES['images']['name'][$i]);
        $target = "uploads/" . $fileName;

        if (move_uploaded_file($tmpFile, $target)) {
            $uploadedImages[] = $fileName;
        }
    }
}

$images_json = json_encode($uploadedImages);

// Insert into database
$sql = "INSERT INTO posts (title, price, price_type, city, delivery, email, phone, show_number, category, description, size, condition, images)
        VALUES ('$title', '$price', '$price_type', '$city', '$delivery', '$email', '$phone', '$show_number', '$category', '$description', '$size', '$condition', '$images_json')";

if ($conn->query($sql) === TRUE) {
    echo "<script>alert('Listing saved successfully!'); window.location.href='index.html';</script>";
} else {
    echo "Error: " . $sql . "<br>" . $conn->error;
}

$conn->close();
?>
