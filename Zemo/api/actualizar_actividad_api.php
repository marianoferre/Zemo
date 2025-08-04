<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit();
}

require_once '../modelos/conexion.php';

$id_usuario = $_SESSION['usuario']['id'];
$conexion = Conexion::conectar();

// Actualizar ultima_actividad con timestamp actual
$sql = "UPDATE usuario SET ultima_actividad = NOW() WHERE id_usuario = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param('i', $id_usuario);
$stmt->execute();
file_put_contents(__DIR__ . '/debug_update.txt', 'Filas afectadas: ' . $stmt->affected_rows);
$stmt->close();
$conexion->close();

echo json_encode(['success' => true]);
?> 