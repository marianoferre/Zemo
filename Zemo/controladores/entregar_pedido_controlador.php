<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar si el usuario está logueado y tiene rol de mesero
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'mesero') {
    header('Location: ../publico/login.php');
    exit();
}

require_once '../modelos/pedido_modelo.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pedido = intval($_POST['id_pedido']);

    $modelo = new PedidoModelo();

    // Cambiar estado a 'Entregado'
    $ok = $modelo->actualizarEstado($id_pedido, 'Entregado');

    if ($ok) {
        header('Location: ../vistas/mesero.php?entregado=1');
        exit;
    } else {
        echo "❌ No se pudo marcar como entregado.";
    }
}