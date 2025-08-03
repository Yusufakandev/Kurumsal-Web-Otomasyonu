<?php
$servername = "localhost";
$username = "senx";
$password = "Opq0G9Yu3Sll";
$dbname = "senx";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Bağlantı hatası: " . $conn->connect_error);
}

// Karakter setini UTF-8 olarak ayarla
$conn->set_charset("utf8mb4");

?>
