<?php
session_start();
if (!isset($_SESSION['token_cliente'])) {
    header('Location: ../index.php');
    exit;
}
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
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>¡Mozo en camino!</title>
    <link rel="stylesheet" href="../publico/css/cliente.css">
    <style>
        body { background: linear-gradient(135deg, #f7f7f7 60%, #e3e6f3 100%); display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .wow-mozo {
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
        .mozo-anim {
            width: 120px;
            height: 120px;
            margin: 0 auto 24px auto;
            position: relative;
            overflow: visible;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .mozo-svg {
            display: block;
            margin: 0 auto;
            position: static;
            max-width: 100%;
            height: auto;
        }
        @keyframes prep-move {
            0% { left: 0; }
            100% { left: 20px; }
        }
        .wow-mozo h1 {
            color: #8d153a;
            font-size: 2.3em;
            margin-bottom: 12px;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .wow-mozo .notificado {
            color: #1976d2;
            font-size: 1.22em;
            font-weight: 600;
            margin-bottom: 18px;
            margin-top: 8px;
            letter-spacing: 0.5px;
            animation: fadein 1.2s;
        }
        @keyframes fadein {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .wow-mozo p {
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
        @media (max-width: 600px) {
            .wow-mozo { padding: 18px 2vw 12px 2vw; min-width: 0; border-radius: 16px; }
            .mozo-anim { width: 80px; height: 80px; margin-bottom: 20px; }
            .wow-mozo h1 { font-size: 1.2em; }
        }
    </style>
</head>
<body>
    <div class="wow-mozo">
        <div class="mozo-anim">
            <svg class="mozo-svg" width="120" height="120" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Reloj de cocina épico con bandeja -->
                <ellipse cx="60" cy="100" rx="38" ry="12" fill="#fff" stroke="#1976d2" stroke-width="2.5"/>
                <!-- Cuerpo del reloj -->
                <circle cx="60" cy="65" r="36" fill="#fff" stroke="#8d153a" stroke-width="3.5"/>
                <circle cx="60" cy="65" r="30" fill="#e3e6f3"/>
                <!-- Números/Marcas -->
                <g stroke="#1976d2" stroke-width="2">
                  <line x1="60" y1="29" x2="60" y2="37"/>
                  <line x1="60" y1="93" x2="60" y2="101"/>
                  <line x1="94" y1="65" x2="86" y2="65"/>
                  <line x1="26" y1="65" x2="34" y2="65"/>
                </g>
                <!-- Manecillas -->
                <line x1="60" y1="65" x2="60" y2="43" stroke="#8d153a" stroke-width="4" stroke-linecap="round"/>
                <line x1="60" y1="65" x2="80" y2="65" stroke="#1976d2" stroke-width="3" stroke-linecap="round"/>
                <circle cx="60" cy="65" r="5" fill="#ffd600" stroke="#8d153a" stroke-width="2"/>
                <!-- Botón superior del timer -->
                <rect x="52" y="15" width="16" height="12" rx="6" fill="#1976d2" stroke="#8d153a" stroke-width="2"/>
                <!-- Bandeja en "mano" del reloj -->
                <ellipse cx="100" cy="90" rx="16" ry="5" fill="#bdbdbd" stroke="#8d153a" stroke-width="1.5"/>
                <rect x="92" y="80" width="16" height="6" rx="3" fill="#fff" stroke="#1976d2" stroke-width="1.5"/>
                <!-- Vapor animado -->
                <path d="M60 15 Q62 10 60 5 Q58 0 60 -5" stroke="#8d153a" stroke-width="2" fill="none">
                  <animate attributeName="d" values="M60 15 Q62 10 60 5 Q58 0 60 -5;M60 15 Q65 8 60 2 Q55 -2 60 -5;M60 15 Q62 10 60 5 Q58 0 60 -5" dur="2.2s" repeatCount="indefinite"/>
                </path>
                <!-- Estrellas épicas -->
                <polygon class="star" points="60,0 62,6 68,6 63,10 65,16 60,12 55,16 57,10 52,6 58,6"/>
                <polygon class="star" points="110,65 112,69 117,69 113,72 115,77 110,74 105,77 107,72 103,69 108,69"/>
                <polygon class="star" points="10,65 12,69 17,69 13,72 15,77 10,74 5,77 7,72 3,69 8,69"/>
                <!-- Rayos de energía -->
                <line class="ray" x1="60" y1="0" x2="60" y2="-10"/>
                <line class="ray" x1="120" y1="65" x2="130" y2="65"/>
                <line class="ray" x1="0" y1="65" x2="-10" y2="65"/>
            </svg>
        </div>
        <h1>¡Mozo en camino!</h1>
        <div class="notificado">El mozo fue notificado y en breve irá a tu mesa.</div>
        <p>Por favor, espera en tu mesa.<br>En unos instantes se acercará un mozo para validar tu pago y confirmar tu pedido.</p>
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
                <tr>
                    <td colspan="2" style="border:none; text-align:right; color:#8d153a; font-weight:bold;">Total:</td>
                    <td class="detalle-total" style="border:none; text-align:left; color:#8d153a; font-weight:bold; padding-left:6px;">
                        $<?php echo number_format($total, 2); ?>
                    </td>
                </tr>
            </table>
        </div>
    </div>
    <script>
    // Polling cada 3 segundos para consultar el estado del pedido y el pago
    const idPedido = <?php echo isset(
        $id_pedido) ? intval($id_pedido) : 0; ?>;
    setInterval(function() {
        fetch('../api/verificar_estado_pedido.php?id_pedido=' + idPedido)
            .then(res => res.json())
            .then(data => {
                if (data.ok) {
                    const estadoPedido = data.estado_pedido;
                    const estadoPago = data.estado_pago;
                    if (estadoPedido === 'Listo para entregar' && estadoPago === 'Pagado') {
                        window.location.href = 'pago_exitoso_final.php';
                    } else if (estadoPedido === 'En preparación' && estadoPago === 'Pagado') {
                        window.location.href = 'pedido_en_preparacion.php';
                    } else if (estadoPedido === 'Entregado') {
                        window.location.href = 'pedido_entregado.php';
                    } else if (estadoPedido === 'Listo para entregar' && estadoPago === 'Pendiente') {
                        window.location.href = 'pedido_listo.php';
                    }
                }
            });
    }, 3000);
    </script>

    <?php include 'Compartidas/footer.php'; ?>
</body>
</html> 