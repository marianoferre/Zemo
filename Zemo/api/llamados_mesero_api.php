<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit();
}

require_once '../modelos/mesa_modelo.php';
require_once '../modelos/conexion.php';

$conexion = (new Conexion())->conectar();

// Si se consulta con tipo_llamado=Caja, devolver solo los llamados de tipo Caja activos
if (isset($_GET['tipo_llamado']) && $_GET['tipo_llamado'] === 'Caja') {
    $sql = "SELECT * FROM llamados_meseros WHERE tipo_llamado = 'Caja' AND estado = 1 ORDER BY hora_llamada ASC";
    $result = $conexion->query($sql);
    $llamados = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $llamados[] = $row;
        }
        $result->free();
    }
    $conexion->close();
    echo json_encode($llamados);
    exit();
}

// Lógica original para el mesero
$id_usuario = $_SESSION['usuario']['id'];
$mesaModelo = new MesaModelo();
$mesasAsignadas = $mesaModelo->obtenerMesasAsignadasAlMozo($id_usuario);
$idsMesas = array_map(function($m) { return $m['id']; }, $mesasAsignadas);

if (empty($idsMesas)) {
    echo json_encode([]);
    exit();
}

// Obtener llamados de las mesas asignadas al mozo
$in = implode(',', array_fill(0, count($idsMesas), '?'));
$sql = "SELECT l.id_llamados, l.id_mesa, m.numero_mesa, l.estado as tipo_llamado, l.hora_llamada 
        FROM llamados_meseros l 
        JOIN mesa m ON l.id_mesa = m.id 
        WHERE l.id_mesa IN ($in) AND l.estado = 1
        ORDER BY l.hora_llamada ASC";

$stmt = $conexion->prepare($sql);
if ($stmt === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Error en la base de datos']);
    exit();
}

$types = str_repeat('i', count($idsMesas));
$stmt->bind_param($types, ...$idsMesas);
$stmt->execute();
$result = $stmt->get_result();
$llamados = [];
while ($row = $result->fetch_assoc()) {
    $llamados[] = $row;
}
$stmt->close();

// Obtener SOLO UN llamado de tipo 'Caja' (el más reciente) para la alerta flotante
$sql_caja = "SELECT id_llamados, id_mesa, tipo_llamado, hora_llamada 
             FROM llamados_meseros 
             WHERE tipo_llamado='Caja' AND estado=1 AND id_usuario = $id_usuario
             ORDER BY hora_llamada DESC LIMIT 1";
$result_caja = $conexion->query($sql_caja);
if ($result_caja && $result_caja->num_rows > 0) {
    $caja_llamado = $result_caja->fetch_assoc();
    $existe = false;
    foreach ($llamados as $llamado) {
        if ($llamado['id_llamados'] == $caja_llamado['id_llamados']) {
            $existe = true;
            break;
        }
    }
    if (!$existe) {
        $llamados[] = $caja_llamado;
    }
}

$conexion->close();
echo json_encode($llamados); 