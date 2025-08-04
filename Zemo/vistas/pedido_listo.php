<?php
session_start();
if (!isset($_SESSION['token_cliente'])) {
    header('Location: ../index.php');
    exit;
}
require_once '../modelos/ChangoModelo.php';
require_once '../modelos/conexion.php';
$conexion = (new Conexion())->conectar();
$id_mesa = isset($_SESSION['id_mesa']) ? intval($_SESSION['id_mesa']) : 0;
$id_cliente = isset($_SESSION['id_cliente']) ? intval($_SESSION['id_cliente']) : 0;
// Obtener último pedido
$res = $conexion->query("SELECT id_pedidos, total FROM pedidos WHERE id_clientes = $id_cliente AND id_mesa = $id_mesa ORDER BY id_pedidos DESC LIMIT 1");
$pedido = $res ? $res->fetch_assoc() : null;
$detalle = [];
if ($pedido) {
    $id_pedido = $pedido['id_pedidos'];
    $total = $pedido['total'];
    $res2 = $conexion->query("SELECT d.cantidad, d.precio_unitario, p.nombre FROM detalle_pedidos d JOIN productos p ON d.id_producto = p.id_producto WHERE d.id_pedidos = $id_pedido");
    while ($row = $res2->fetch_assoc()) {
        $detalle[] = $row;
    }
} else {
    $total = 0;
}
// Consultar estado de pago
$estado_pago = 'Pendiente';
if ($pedido) {
    $res_pago = $conexion->query("SELECT Estado_pago FROM pagos WHERE id_pedidos = $id_pedido ORDER BY id_pago DESC LIMIT 1");
    if ($res_pago && $row_pago = $res_pago->fetch_assoc()) {
        $estado_pago = $row_pago['Estado_pago'];
    }
}
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido listo</title>
    <link rel="stylesheet" href="../publico/css/cliente.css">
    <style>
        body { background: linear-gradient(135deg, #f7f7f7 60%, #e3e6f3 100%); display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .mensaje-pedido {
            background: #fff;
            padding: 56px 24px 40px 24px;
            border-radius: 28px;
            box-shadow: 0 8px 40px #8d153a22, 0 1.5px 8px #1976d222;
            text-align: center;
            min-width: 320px;
            max-width: 98vw;
            animation: popin 0.7s cubic-bezier(.68,-0.55,.27,1.55);
            position: relative;
        }
        @keyframes popin {
            0% { transform: scale(0.7); opacity: 0; }
            80% { transform: scale(1.08); }
            100% { transform: scale(1); opacity: 1; }
        }
        .listo-anim {
            width: 120px;
            height: 120px;
            margin: 0 auto 24px auto;
            position: relative;
            overflow: visible;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .listo-svg {
            display: block;
            margin: 0 auto;
            position: static;
            max-width: 100%;
            height: auto;
        }
        .mensaje-pedido h1 {
            color: #ff9800;
            font-size: 2.3em;
            margin-bottom: 12px;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .mensaje-pedido p {
            color: #333;
            font-size: 1.13em;
            margin-bottom: 22px;
        }
        .detalle-pedido { margin: 32px 0 12px 0; text-align: left; }
        .detalle-pedido table { width: 100%; border-collapse: collapse; font-size: 1.08em; }
        .detalle-pedido th, .detalle-pedido td { padding: 10px 8px; border-bottom: 1px solid #eee; }
        .detalle-pedido th { background: #f0f0f0; }
        .detalle-total {
            text-align: left;
            font-size: 1.25em;
            font-weight: bold;
            color: #8d153a;
            background: none;
            border-radius: 0;
            padding: 10px 0 10px 6px;
            margin-top: 8px;
            letter-spacing: 0.5px;
        }
        .star {
            fill: #ffd600;
            opacity: 0.85;
            filter: drop-shadow(0 0 4px #ffd60088);
        }
        .ray {
            stroke: #1976d2;
            stroke-width: 2.5;
            stroke-linecap: round;
            opacity: 0.7;
        }
        .btn-llamar, .btn-pagar {
            background: linear-gradient(90deg, #ff9800 60%, #ffb300 100%);
            color: #fff;
            border: none;
            padding: 14px 32px;
            border-radius: 24px;
            font-size: 1.15em;
            font-weight: bold;
            cursor: pointer;
            margin-top: 24px;
            margin-bottom: 8px;
            box-shadow: 0 2px 12px #ff980033;
            transition: background 0.2s, transform 0.2s;
            outline: none;
            display: block;
            width: 100%;
            max-width: 320px;
            margin-left: auto;
            margin-right: auto;
        }
        .btn-pagar {
            background: linear-gradient(90deg, #4caf50 60%, #388e3c 100%);
            margin-top: 8px;
        }
        .btn-llamar:hover {
            background: linear-gradient(90deg, #ffb300 60%, #ff9800 100%);
            transform: translateY(-2px) scale(1.04);
        }
        .btn-pagar:hover {
            background: linear-gradient(90deg, #388e3c 60%, #4caf50 100%);
            transform: translateY(-2px) scale(1.04);
        }
        .mensaje-ayuda {
            color: #4caf50;
            font-weight: bold;
            margin-top: 18px;
            display:none;
            text-align: center;
        }
        @media (max-width: 600px) {
            .mensaje-pedido { padding: 18px 2vw 12px 2vw; min-width: 0; border-radius: 16px; }
            .listo-anim { width: 80px; height: 80px; margin-bottom: 20px; }
            .mensaje-pedido h1 { font-size: 1.2em; }
        }
    </style>
</head>
<body>
    <div class="mensaje-pedido">
        <h1>¡Su pedido está listo!</h1>
        <p>¡Su comida está preparada y lista para ser entregada!<br>Total a pagar: <strong>$<?php echo number_format($total, 2); ?></strong></p>
        <div class="detalle-pedido">
            <h3>Detalle del pedido:</h3>
            <table>
                <tr><th>Producto</th><th>Cantidad</th><th>Precio</th></tr>
                <?php foreach ($detalle as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['nombre']); ?></td>
                    <td><?php echo intval($item['cantidad']); ?></td>
                    <td>$<?php echo number_format($item['precio_unitario'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <button class="btn-llamar" id="btn-llamar">Llamar mesero</button>
        <?php if ($estado_pago === 'Pendiente'): ?>
            <button class="btn-pagar" id="btn-pagar">Pagar</button>
        <?php endif; ?>
        <div class="mensaje-ayuda" id="mensaje-ayuda">¡El mozo fue notificado y se acercará a tu mesa!</div>
    </div>
    <script src="/resto03/Admin2.0/publico/js/general.js"></script>
    <script>
    // Eliminar el polling automático para salir de esta pantalla
    // Lógica de los botones
    document.getElementById('btn-llamar').onclick = function() {
        console.log('Click en llamar mesero');
        fetch('../controladores/chango_controlador.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'accion=llamar_ayuda'
        })
        .then(res => res.json())
        .then(data => {
            console.log('Respuesta fetch AYUDA:', data);
            document.getElementById('mensaje-ayuda').style.display = 'block';
            document.getElementById('btn-llamar').disabled = true;
        })
        .catch(err => {
            console.error('Error en fetch AYUDA:', err);
        });
    };
    <?php if ($estado_pago === 'Pendiente'): ?>
    document.getElementById('btn-pagar').onclick = function() {
        console.log('Click en pagar');
        fetch('../controladores/chango_controlador.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'accion=llamar_pagar&id_pedido=<?php echo $id_pedido; ?>'
        })
        .then(res => res.json())
        .then(data => {
            console.log('Respuesta fetch PAGAR:', data);
            document.getElementById('mensaje-ayuda').style.display = 'block';
            document.getElementById('btn-pagar').disabled = true;
        })
        .catch(err => {
            console.error('Error en fetch PAGAR:', err);
        });
    };
    <?php endif; ?>
    </script>

    <script>
    // Polling para detectar si el pago fue realizado
    const idPedido = <?php echo isset($id_pedido) ? intval($id_pedido) : 0; ?>;
    setInterval(function() {
        fetch('../api/verificar_estado_pedido.php?id_pedido=' + idPedido)
            .then(res => res.json())
            .then(data => {
                if (data.ok) {
                    if (data.estado_pago === 'Pagado') {
                        window.location.href = 'pago_exitoso_final.php';
                    }
                }
            });
    }, 3000);
    </script>

    <?php include 'Compartidas/footer.php'; ?>
</body>
</html> 
