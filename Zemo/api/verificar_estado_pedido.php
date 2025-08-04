<?php
header('Content-Type: application/json');

require_once '../modelos/pedido_modelo.php';

$id_pedido = isset($_GET['id_pedido']) ? intval($_GET['id_pedido']) : 0;

if ($id_pedido <= 0) {
    echo json_encode(['error' => 'ID de pedido inválido']);
    exit;
}

try {
    $pedidoModelo = new PedidoModelo();
    $pedido = $pedidoModelo->obtenerPorId($id_pedido);
    $estado_pago = $pedidoModelo->verificar_estado_pago_pedido($id_pedido);
    
    if (!$pedido) {
        echo json_encode(['error' => 'Pedido no encontrado']);
        exit;
    }
    
    echo json_encode([
        'ok' => true,
        'estado_pedido' => $pedido['estado'],
        'estado_pago' => $estado_pago['Estado_pago'] ?? null,
        'metodo_pago' => $estado_pago['metodo_pago'] ?? null,
        'id_pedido' => $pedido['id_pedidos']
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Error al verificar estado: ' . $e->getMessage()]);
}
?> 