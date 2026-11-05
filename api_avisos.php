<?php
// Cabeceras CORS obligatorias para la integración con Vite (Puerto 5173)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

// Respuesta a peticiones preflight (OPTIONS)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

header('Content-Type: application/json; charset=utf-8');

// Configuración de la Base de Datos
$host = "localhost";
$user = "root";
$password = "";
$dbname = "cbtis234_db";

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Conexión fallida: " . $conn->connect_error]);
    exit();
}

// Consulta de los avisos
$sql = "SELECT id_aviso, titulo, contenido, categoria, emisor, fecha_publicacion FROM avisos WHERE estatus_visibilidad = 1 ORDER BY fecha_publicacion DESC";
$result = $conn->query($sql);

$avisos = array();
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $avisos[] = $row;
    }
}

echo json_encode($avisos, JSON_UNESCAPED_UNICODE);
$conn->close();
?>