<?php
// Permitir peticiones desde el puerto de Vite (5173)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Content-Type: application/json; charset=UTF-8");

$servidor   = "localhost";
$usuario    = "root";
$password   = "";
$base_datos = "cbtis234_db";

$conexion = new mysqli($servidor, $usuario, $password, $base_datos);

if ($conexion->connect_error) {
    die(json_encode(["error" => "Error de conexión: " . $conexion->connect_error]));
}

$conexion->set_charset("utf8mb4");
?>