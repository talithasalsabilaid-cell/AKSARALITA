
<?php
// Koneksi Database Hosting InfinityFree

$host = "sql112.infinityfree.com";
$user = "if0_43728241";
$pass = "Aksaralita2026";
$db   = "if0_43728241_aksaralita";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal.");
}

mysqli_set_charset($conn, "utf8mb4");
?>
