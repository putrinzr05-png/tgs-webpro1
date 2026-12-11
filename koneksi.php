<?php
$host = "127.0.0.1";
$username = "root";
$password = "";
$database = "latihan3a";

mysqli_report(MYSQLI_REPORT_OFF);

$koneksi = mysqli_connect($host, $username, $password, $database);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>