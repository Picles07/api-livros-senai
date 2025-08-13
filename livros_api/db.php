<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "biblioteca_api";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die(json_encode(["error" => "Falha na conexão: " . $conn->connect_error]));
}
?>
