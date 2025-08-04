<?php
require_once '../modelos/ChangoModelo.php';
require_once '../modelos/ProductoModelo.php';
require_once '../modelos/PedidoModelo.php';
require_once '../modelos/conexion.php';
session_start();

header('Content-Type: application/json');

$respuesta = ['success' => false, 'mensaje' => '', 'data' => null];

if (!isset($_SESSION['id_cliente'])) {
    $respuesta['mensaje'] = 'Sesión de cliente no válida.';
    echo json_encode($respuesta);
    exit;
}

$id_cliente = $_SESSION['id_cliente'];
$changoModelo = new ChangoModelo();
$productoModelo = new ProductoModelo();

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

switch ($accion) {
    case 'obtener':
        $id_chango = $changoModelo->obtenerChango($id_cliente);
        if ($id_chango) {
            $detalle = $changoModelo->obtenerDetalle($id_chango);
            $respuesta['success'] = true;
            $respuesta['data'] = $detalle;
        } else {
            $respuesta['mensaje'] = 'El chango está vacío.';
        }
        break;
    case 'agregar':
        $id_producto = intval($_POST['id_producto'] ?? 0);
        $cantidad = intval($_POST['cantidad'] ?? 1);
        if ($id_producto > 0 && $cantidad > 0) {
            $id_chango = $changoModelo->obtenerChango($id_cliente);
            if (!$id_chango) {
                $id_chango = $changoModelo->crearChango($id_cliente);
            }
            $producto = null;
            foreach ($productoModelo->obtenerTodos() as $prod) {
                if ($prod['id_producto'] == $id_producto) {
                    $producto = $prod;
                    break;
                }
            }
            if ($producto) {
                $changoModelo->agregarProducto($id_chango, $id_producto, $cantidad, $producto['precio']);
                $respuesta['success'] = true;
                $respuesta['mensaje'] = 'Producto agregado al chango.';
            } else {
                $respuesta['mensaje'] = 'Producto no encontrado.';
            }
        } else {
            $respuesta['mensaje'] = 'Datos inválidos.';
        }
        break;
    case 'actualizar':
        $id_producto = intval($_POST['id_producto'] ?? 0);
        $cantidad = intval($_POST['cantidad'] ?? 1);
        $id_chango = $changoModelo->obtenerChango($id_cliente);
        if ($id_chango && $id_producto > 0 && $cantidad > 0) {
            $changoModelo->actualizarProducto($id_chango, $id_producto, $cantidad);
            $respuesta['success'] = true;
            $respuesta['mensaje'] = 'Cantidad actualizada.';
        } else {
            $respuesta['mensaje'] = 'Datos inválidos.';
        }
        break;
    case 'eliminar':
        $id_producto = intval($_POST['id_producto'] ?? 0);
        $id_chango = $changoModelo->obtenerChango($id_cliente);
        if ($id_chango && $id_producto > 0) {
            $changoModelo->eliminarProducto($id_chango, $id_producto);
            $respuesta['success'] = true;
            $respuesta['mensaje'] = 'Producto eliminado.';
        } else {
            $respuesta['mensaje'] = 'Datos inválidos.';
        }
        break;
    case 'vaciar':
        $id_chango = $changoModelo->obtenerChango($id_cliente);
        if ($id_chango) {
            $changoModelo->vaciarChango($id_chango);
            $respuesta['success'] = true;
            $respuesta['mensaje'] = 'Chango vaciado.';
        } else {
            $respuesta['mensaje'] = 'No hay chango para vaciar.';
        }
        break;
    case 'confirmar_pedido':
        $comentario = isset($_POST['comentario']) ? trim($_POST['comentario']) : '';
        $id_mesa = isset($_SESSION['id_mesa']) ? intval($_SESSION['id_mesa']) : 0;
        $pedidoModelo = new PedidoModelo();
        $id_pedido = $pedidoModelo->crearPedidoDesdeChango($id_cliente, $id_mesa, $comentario);
        if ($id_pedido) {
            $respuesta['success'] = true;
            $respuesta['exito'] = true;
            $respuesta['mensaje'] = 'Pedido confirmado.';
        } else {
            $respuesta['mensaje'] = 'No se pudo confirmar el pedido.';
        }
        break;
    case 'metodos_pago':
        $conexion = (new Conexion())->conectar();
        $result = $conexion->query("SELECT id_metodo_pago, descripcion FROM metodo_pago WHERE habilitado=1");
        $metodos = [];
        while ($row = $result->fetch_assoc()) {
            $metodos[] = $row;
        }
        $respuesta['success'] = true;
        $respuesta['data'] = $metodos;
        break;
    case 'registrar_pago':
        $id_mesa = isset($_SESSION['id_mesa']) ? intval($_SESSION['id_mesa']) : 0;
        $id_cliente = isset($_SESSION['id_cliente']) ? intval($_SESSION['id_cliente']) : 0;
        $metodo_pago = intval($_POST['metodo_pago'] ?? 0);
        $debug = [];
        if (!$id_cliente || !$id_mesa) {
            $respuesta['mensaje'] = 'Faltan datos de sesión (cliente o mesa).';
            $respuesta['debug'] = ['id_cliente' => $id_cliente, 'id_mesa' => $id_mesa];
            break;
        }
        $conexion = (new Conexion())->conectar();
        $res = $conexion->query("SELECT id_pedidos, total FROM pedidos WHERE id_clientes = $id_cliente AND id_mesa = $id_mesa ORDER BY id_pedidos DESC LIMIT 1");
        if (!$res) {
            $respuesta['mensaje'] = 'Error en consulta de pedidos: ' . $conexion->error;
            break;
        }
        $pedido = $res->fetch_assoc();
        if ($pedido && $metodo_pago > 0) {
            $id_pedido = $pedido['id_pedidos'];
            $monto = $pedido['total'];
            $id_usuario_valido = 1; // admin
            $stmt = $conexion->prepare("INSERT INTO pagos (id_pedidos, id_usuarios, id_metodo_pago, Estado_pago, monto) VALUES (?, ?, ?, 'Pendiente', ?)");
            if (!$stmt) {
                $respuesta['mensaje'] = 'Error en prepare pagos: ' . $conexion->error;
                break;
            }
            $stmt->bind_param('iiid', $id_pedido, $id_usuario_valido, $metodo_pago, $monto);
            $ok = $stmt->execute();
            if (!$ok) {
                $respuesta['mensaje'] = 'Error al insertar pago: ' . $stmt->error;
                $stmt->close();
                break;
            }
            $stmt->close();
            // Notificar al mozo asignado a la mesa
            $res_mozo = $conexion->query("SELECT id_usuario FROM asignaciones_meseros WHERE id_mesa = $id_mesa ORDER BY hora_asignacion DESC LIMIT 1");
            if ($res_mozo && $row_mozo = $res_mozo->fetch_assoc()) {
                $id_usuario_mozo = $row_mozo['id_usuario'];
                $stmt2 = $conexion->prepare("INSERT INTO llamados_meseros (id_usuario, id_mesa, estado, tipo_llamado) VALUES (?, ?, 1, 'Validar pago')");
                if ($stmt2) {
                    $stmt2->bind_param('ii', $id_usuario_mozo, $id_mesa);
                    $stmt2->execute();
                    $stmt2->close();
                    $respuesta['success'] = true;
                    $respuesta['mensaje'] = 'Pago registrado y mozo asignado notificado.';
                } else {
                    $respuesta['mensaje'] = 'Error en prepare llamados_meseros: ' . $conexion->error;
                }
            } else {
                $respuesta['mensaje'] = 'No hay mozo asignado a esta mesa para notificar.';
            }
        } else {
            $respuesta['mensaje'] = 'No se encontró el pedido o método de pago inválido.';
            $respuesta['debug'] = ['pedido' => $pedido, 'metodo_pago' => $metodo_pago];
        }
        break;
    case 'estado_pago':
        $id_mesa = isset($_SESSION['id_mesa']) ? intval($_SESSION['id_mesa']) : 0;
        $id_cliente = isset($_SESSION['id_cliente']) ? intval($_SESSION['id_cliente']) : 0;
        $conexion = (new Conexion())->conectar();
        $res = $conexion->query("SELECT p.id_pedidos FROM pedidos p WHERE p.id_clientes = $id_cliente AND p.id_mesa = $id_mesa ORDER BY p.id_pedidos DESC LIMIT 1");
        $pedido = $res ? $res->fetch_assoc() : null;
        if ($pedido) {
            $id_pedido = $pedido['id_pedidos'];
            $res2 = $conexion->query("SELECT Estado_pago FROM pagos WHERE id_pedidos = $id_pedido ORDER BY id_pago DESC LIMIT 1");
            $pago = $res2 ? $res2->fetch_assoc() : null;
            if ($pago) {
                $respuesta['success'] = true;
                $respuesta['estado'] = $pago['Estado_pago'];
            } else {
                $respuesta['mensaje'] = 'No se encontró el pago.';
            }
        } else {
            $respuesta['mensaje'] = 'No se encontró el pedido.';
        }
        break;
    case 'llamar_ayuda':
        $id_mesa = isset($_SESSION['id_mesa']) ? intval($_SESSION['id_mesa']) : 0;
        $conexion = (new Conexion())->conectar();
        $res_mozo = $conexion->query("SELECT id_usuario FROM asignaciones_meseros WHERE id_mesa = $id_mesa ORDER BY hora_asignacion DESC LIMIT 1");
        if ($res_mozo && $row_mozo = $res_mozo->fetch_assoc()) {
            $id_usuario_mozo = $row_mozo['id_usuario'];
            $stmt = $conexion->prepare("INSERT INTO llamados_meseros (id_usuario, id_mesa, estado, tipo_llamado) VALUES (?, ?, 1, 'Ayuda')");
            if (!$stmt) {
                $respuesta['mensaje'] = 'Error en prepare llamados_meseros: ' . $conexion->error;
                break;
            }
            $stmt->bind_param('ii', $id_usuario_mozo, $id_mesa);
            $ok = $stmt->execute();
            $stmt->close();
            $respuesta['success'] = $ok;
            if ($ok) {
                $respuesta['mensaje'] = 'Mozo notificado.';
            } else {
                $respuesta['mensaje'] = 'No se pudo notificar al mozo.';
            }
        } else {
            $respuesta['success'] = false;
            $respuesta['mensaje'] = 'No hay mozo asignado a esta mesa.';
        }
        break;
    case 'estado_pedido':
        $id_mesa = isset($_SESSION['id_mesa']) ? intval($_SESSION['id_mesa']) : 0;
        $id_cliente = isset($_SESSION['id_cliente']) ? intval($_SESSION['id_cliente']) : 0;
        $conexion = (new Conexion())->conectar();
        $res = $conexion->query("SELECT estado FROM pedidos WHERE id_clientes = $id_cliente AND id_mesa = $id_mesa ORDER BY id_pedidos DESC LIMIT 1");
        $pedido = $res ? $res->fetch_assoc() : null;
        if ($pedido) {
            $respuesta['success'] = true;
            $respuesta['estado'] = $pedido['estado'];
        } else {
            $respuesta['mensaje'] = 'No se encontró el pedido.';
        }
        break;
    case 'llamar_pagar':
        $id_mesa = isset($_SESSION['id_mesa']) ? intval($_SESSION['id_mesa']) : 0;
        $conexion = (new Conexion())->conectar();
        $res_mozo = $conexion->query("SELECT id_usuario FROM asignaciones_meseros WHERE id_mesa = $id_mesa ORDER BY hora_asignacion DESC LIMIT 1");
        if ($res_mozo && $row_mozo = $res_mozo->fetch_assoc()) {
            $id_usuario_mozo = $row_mozo['id_usuario'];
            $stmt = $conexion->prepare("INSERT INTO llamados_meseros (id_usuario, id_mesa, estado, tipo_llamado) VALUES (?, ?, 1, 'Pagar')");
            if (!$stmt) {
                $respuesta['mensaje'] = 'Error en prepare llamados_meseros: ' . $conexion->error;
                break;
            }
            $stmt->bind_param('ii', $id_usuario_mozo, $id_mesa);
            $ok = $stmt->execute();
            $stmt->close();
            $respuesta['success'] = $ok;
            if ($ok) {
                $respuesta['mensaje'] = 'Mozo notificado para cobrar.';
            } else {
                $respuesta['mensaje'] = 'No se pudo notificar al mozo.';
            }
        } else {
            $respuesta['success'] = false;
            $respuesta['mensaje'] = 'No hay mozo asignado a esta mesa.';
        }
        break;
    default:
        $respuesta['mensaje'] = 'Acción no válida.';
        break;
}

echo json_encode($respuesta); 