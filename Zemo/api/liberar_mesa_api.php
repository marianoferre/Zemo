<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../modelos/mesa_modelo.php';

header('Content-Type: application/json');

// Verificar si el usuario está logueado y tiene rol de mesero
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'mesero') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit();
}

if (!isset($_POST['id_mesa'])) {
    echo json_encode(['success' => false, 'error' => 'Falta id_mesa']);
    exit;
}

$id_mesa = intval($_POST['id_mesa']);
$mesaModelo = new MesaModelo();

if ($mesaModelo->actualizarEstadoMesa($id_mesa, 'libre')) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'No se pudo actualizar']);
} 