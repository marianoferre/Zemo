<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit();
}

require_once '../modelos/mesa_modelo.php';
require_once '../modelos/llamados_modelo.php';
require_once '../modelos/conexion.php';

$id_usuario = $_SESSION['usuario']['id'];
$id_llamados = $_POST['id_llamados'] ?? null;

error_log("API borrar_llamado: Usuario ID: $id_usuario, Llamado ID: $id_llamados");

if (!$id_llamados) {
    http_response_code(400);
    echo json_encode(['error' => 'Falta id_llamados']);
    exit();
}

$mesaModelo = new MesaModelo();
$mesasAsignadas = $mesaModelo->obtenerMesasAsignadasAlMozo($id_usuario);
$idsMesas = array_map(function($m) { return $m['id']; }, $mesasAsignadas);

error_log("API borrar_llamado: Mesas asignadas: " . json_encode($idsMesas));

$conexion = (new Conexion())->conectar();

// Verificar que el llamado corresponde a una mesa asignada O es de tipo 'Caja'
$stmt = $conexion->prepare('SELECT id_mesa, tipo_llamado FROM llamados_meseros WHERE id_llamados = ?');
$stmt->bind_param('i', $id_llamados);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

error_log("API borrar_llamado: Llamado encontrado: " . json_encode($row));

if (!$row) {
    http_response_code(404);
    echo json_encode(['error' => 'Llamado no encontrado']);
    exit();
}

// Permitir borrar si es de tipo 'Caja' O si la mesa está asignada al mozo
if ($row['tipo_llamado'] !== 'Caja' && !in_array($row['id_mesa'], $idsMesas)) {
    error_log("API borrar_llamado: No autorizado - tipo: " . $row['tipo_llamado'] . ", mesa: " . $row['id_mesa']);
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado para borrar este llamado']);
    exit();
}

// Borrar el llamado
$stmt = $conexion->prepare('DELETE FROM llamados_meseros WHERE id_llamados = ?');
$stmt->bind_param('i', $id_llamados);
$resultado = $stmt->execute();
$stmt->close();
$conexion->close();

error_log("API borrar_llamado: Resultado del borrado: " . ($resultado ? 'exitoso' : 'fallido'));

if ($resultado) {
    echo json_encode(['success' => true, 'message' => 'Llamado eliminado correctamente']);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Error al eliminar el llamado']);
} 