<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../modelos/pedido_modelo.php';
require_once '../modelos/CarritoModelo.php';
//require_once 'crear_preferencia_mp.php';

if (!isset($_SESSION['usuario'])) {
    header('Location: ../publico/login.php');
    exit();
}

$id_carrito = isset($_POST['id_carrito']) ? intval($_POST['id_carrito']) : null;
//$metodo_pago = isset($_POST['metodo_pago']) ? $_POST['metodo_pago'] : null;
$id_mesa = $_SESSION['id_mesa'] ?? null;
/*
if (!$id_carrito || !$id_mesa || !$metodo_pago) {
    header('Location: ../vistas/carrito.php?id=' . $id_carrito . '&error=datos_incompletos');
    exit();
}*/
error_log("id_carrito: " . var_export($id_carrito, true));
error_log("id_mesa: " . var_export($id_mesa, true));


if (!$id_carrito || !$id_mesa) {
    die('Faltan datos necesarios para confirmar el pedido.');
}
$pedidoModelo = new PedidoModelo();

// Verificar stock antes de proceder
// if (!$pedidoModelo->verificarStockCarrito($id_carrito)) {
//     header('Location: ../vistas/carrito.php?id=' . $id_carrito . '&error=stock_insuficiente');
//     exit();
// }
//$id_pedido = $pedidoModelo->crearDesdeCarrito($id_carrito, $id_mesa, $metodo_pago);
$id_pedido = $pedidoModelo->crearDesdeCarrito($id_carrito, $id_mesa);
/*
if ($id_pedido) {
    if ($metodo_pago === 'mp') {
        // Lógica para Mercado Pago
        $carritoModelo = new CarritoModelo();
        $productos = $carritoModelo->obtenerProductos($id_carrito);
        $total = 0;
        foreach ($productos as $p) {
            $total += $p['subtotal'];
        }
        
        $mercadoPago = new MercadoPagoController();
        $preference_url = $mercadoPago->crear_preferencia($id_pedido, "Pedido #$id_pedido", $total);
        
        if ($preference_url) {
            header("Location: " . $preference_url);
            exit();
        } else {
            header('Location: ../vistas/carrito.php?id=' . $id_carrito . '&error=mp_fallo');
            exit();
        }

    } elseif ($metodo_pago === 'efectivo') {
        // Lógica para pago en efectivo
        header('Location: ../vistas/mozo_camino.php?id_pedido=' . $id_pedido);
        exit();
    }
} else {
    header('Location: ../vistas/carrito.php?id=' . $id_carrito . '&error=general');
    exit();
}*/

if ($id_pedido) {
    unset($_SESSION['mesa_actual']); // Limpiar mesa actual al confirmar
    header('Location: ../vistas/mesero.php?confirmado=1');
    exit;
} else {
    header('Location: ../vistas/carrito.php?id=' . $id_carrito . '&error=stock_insuficiente');
    exit();
}