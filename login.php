<?php
session_start();

$conn = new mysqli("localhost:3307", "root", "", "craigslist_malaysia");
$email = $_POST['email'];
$password = $_POST['password'];

// query plain text sementara
$sql = "SELECT * FROM users WHERE email='$email' AND password='$password'";
$result = $conn->query($sql);

if($result->num_rows > 0){
    $user = $result->fetch_assoc();

    $_SESSION['email']  = $user['email'];
    $_SESSION['name']   = !empty($user['name']) ? $user['name'] : 'User'; 
    $_SESSION['avatar'] = !empty($user['avatar']) ? $user['avatar'] : 'default.png';

    header("Location: dashboard.php");
    exit();
}else{
    echo "<script>alert('Email atau password salah!');
          window.location.href='signin.html';</script>";
}
