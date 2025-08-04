<?php
header('Content-Type: application/json');
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if ($data['action'] === 'crear') {
        try {
            $mysqli->begin_transaction();
            
            // Crear pedido
            $stmt = $mysqli->prepare("INSERT INTO pedidos (id_usuario, id_clientes, id_mesa, estado, total, comentarios) VALUES (?, ?, ?, ?, ?, ?)");
            $estado = 'Pendiente';
            $stmt->bind_param("iiissd", $data['id_usuario'], $data['id_clientes'], $data['id_mesa'], $estado, $data['total'], $data['comentarios']);
            $stmt->execute();
            $id_pedido = $mysqli->insert_id;
            $stmt->close();
            
            // Insertar detalles del pedido
            foreach ($data['productos'] as $producto) {
                $stmt = $mysqli->prepare("INSERT INTO detalle_pedidos (id_pedidos, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("iiid", $id_pedido, $producto['id_producto'], $producto['cantidad'], $producto['precio_unitario']);
                $stmt->execute();
                $stmt->close();
            }
            
            // Si el pago es al principio, crear registro de pago
            if ($data['pago_al_principio']) {
                $stmt = $mysqli->prepare("INSERT INTO pagos (id_pedidos, id_usuarios, id_metodo_pago, Estado_pago, monto) VALUES (?, ?, ?, ?, ?)");
                $estado_pago = 'Pagado';
                $stmt->bind_param("iiisd", $id_pedido, $data['id_usuario'], $data['metodo_pago'], $estado_pago, $data['total']);
                $stmt->execute();
                $stmt->close();
            }
            
            $mysqli->commit();
            echo json_encode(['success' => true, 'id_pedido' => $id_pedido]);
            
        } catch (Exception $e) {
            $mysqli->rollback();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } else if ($data['action'] === 'actualizar_estado') {
        $stmt = $mysqli->prepare("UPDATE pedidos SET estado = ? WHERE id_pedidos = ?");
        $stmt->bind_param("si", $data['estado'], $data['id_pedido']);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Error al actualizar estado']);
        }
        $stmt->close();
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['id_pedido'])) {
        // Obtener pedido específico
        $stmt = $mysqli->prepare("
            SELECT p.*, mp.descripcion as metodo_pago_descripcion,
                   (SELECT Estado_pago FROM pagos WHERE id_pedidos = p.id_pedidos ORDER BY id_pago DESC LIMIT 1) as estado_pago
            FROM pedidos p
            LEFT JOIN metodo_pago mp ON mp.id_metodo_pago = (
                SELECT id_metodo_pago FROM pagos WHERE id_pedidos = p.id_pedidos ORDER BY id_pago DESC LIMIT 1
            )
            WHERE p.id_pedidos = ?
        ");
        $stmt->bind_param("i", $_GET['id_pedido']);
        $stmt->execute();
        $result = $stmt->get_result();
        $pedido = $result->fetch_assoc();
        
        if ($pedido) {
            echo json_encode(['success' => true, 'pedido' => $pedido]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Pedido no encontrado']);
        }
        $stmt->close();
    } else {
        // Obtener todos los pedidos
        $result = $mysqli->query("SELECT * FROM pedidos ORDER BY fecha DESC");
        $pedidos = $result->fetch_all(MYSQLI_ASSOC);
        echo json_encode($pedidos);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
}
?> 