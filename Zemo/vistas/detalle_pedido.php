<?php
session_start();
require_once '../modelos/producto_modelo.php';
require_once '../modelos/pedido_modelo.php';
require_once '../modelos/detalle_pedido_modelo.php';

// Obtener ID del pedido desde GET
$id_pedido = isset($_GET['id']) ? $_GET['id'] : null;

if (!$id_pedido) {
    die('❌ Falta el ID del pedido.');
}

$pedidoModelo = new PedidoModelo();
$detalleModelo = new DetallePedidoModelo();

$pedido = $pedidoModelo->obtenerPorId($id_pedido);

if (!$pedido) {
    die('❌ El pedido no existe.');
}

// ❌ Si ya está entregado o agregado, redirige
if ($pedido['estado'] === 'Entregado' || $pedido['estado'] === 'Agregado') {
    header('Location: mesero.php');
    exit;
}

$detalles = $detalleModelo->obtenerPorPedido($id_pedido);

// Calcular total
$totalGeneral = 0;
foreach ($detalles as $detalle) {
    $totalGeneral += $detalle['subtotal'];
}

// Función para obtener clase CSS del estado
function getEstadoClass($estado) {
    switch ($estado) {
        case 'Pendiente':
            return 'estado-pendiente';
        case 'En preparación':
            return 'estado-preparacion';
        case 'Listo para entregar':
            return 'estado-listo';
        default:
            return 'estado-pendiente';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle del Pedido #<?= $id_pedido ?></title>
    <link rel="stylesheet" href="../publico/css/detalle_pedido.css?v=1.0">
</head>
<body>

<div class="container">
    <!-- Botón volver -->
    <a href="javascript:history.back()" class="volver-link">
        🔙 Volver
    </a>

    <!-- Header con información del pedido -->
    <div class="header">
        <h1>📋 Detalle del Pedido #<?= $id_pedido ?></h1>
        <div class="pedido-info">
            <div>Mesa: <?= htmlspecialchars($pedido['id_mesa']) ?></div>
            <div>Fecha: <?= date('d/m/Y H:i', strtotime($pedido['fecha'])) ?></div>
        </div>
        <div class="estado-pedido <?= getEstadoClass($pedido['estado']) ?>">
            <?= htmlspecialchars($pedido['estado']) ?>
        </div>
    </div>

    <?php if (empty($detalles)): ?>
        <!-- Carrito vacío -->
        <div class="carrito-vacio">
            <p>🛒 No hay productos agregados aún.</p>
        </div>
    <?php else: ?>
        <!-- Lista de productos -->
        <div class="productos-lista">
            <?php foreach ($detalles as $detalle): ?>
                <div class="producto-item">
                    <div class="producto-info">
                        <div class="producto-nombre"><?= htmlspecialchars($detalle['nombre']) ?></div>
                        <div class="producto-detalles">
                            Precio unitario: $<?= number_format($detalle['precio_unitario'], 0, ',', '.') ?>
                        </div>
                    </div>
                    <div class="producto-precio">
                        <span class="producto-cantidad"><?= $detalle['total_cantidad'] ?>x</span>
                        <div class="producto-subtotal">$<?= number_format($detalle['subtotal'], 0, ',', '.') ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Total -->
        <div class="total-section">
            <h2>💰 Total del Pedido</h2>
            <p class="total-valor">$<?= number_format($totalGeneral, 0, ',', '.') ?></p>
        </div>
    <?php endif; ?>

    <!-- Botón de entregar -->
    <?php if ($pedido['estado'] === 'Listo para entregar'): ?>
        <div class="entregar-form">
            <form action="../controladores/entregar_pedido_controlador.php" method="POST">
                <input type="hidden" name="id_pedido" value="<?= $id_pedido ?>">
                <button type="submit" class="boton-entregar">
                    🚚 Marcar como Entregado
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
// Auto-redirect si el pedido cambia de estado
setInterval(() => {
    fetch(`../api/verificar_estado_pedido.php?id_pedido=<?= $id_pedido ?>`)
        .then(res => res.json())
        .then(data => {
            if (data.estado === 'Entregado' || data.estado === 'Agregado') {
                window.location.href = 'mesero.php';
            }
        })
        .catch(err => console.log('Error verificando estado:', err));
}, 5000);
</script>

</body>
</html>


            