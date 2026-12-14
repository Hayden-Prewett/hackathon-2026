<?php
$username = "hackathon-admin";
$dbPassword = "password123!";
$dbname = "hackathon-26";

$conn = new PDO(
    "mysql:host=localhost;dbname=$dbname;charset=utf8mb4",
    $username,
    $dbPassword,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);