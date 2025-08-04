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
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido en preparación</title>
    <link rel="stylesheet" href="../publico/css/cliente.css">
    <style>
        body { background: linear-gradient(135deg, #f7f7f7 60%, #e3e6f3 100%); display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .epic-prep {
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
        .prep-anim {
            width: 120px;
            height: 120px;
            margin: 0 auto 24px auto;
            position: relative;
            overflow: visible;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .prep-svg {
            display: block;
            margin: 0 auto;
            position: static;
            max-width: 100%;
            height: auto;
        }
        .btn-llamar {
            background: linear-gradient(90deg, #2196f3 60%, #1976d2 100%);
            color: #fff;
            border: none;
            padding: 14px 32px;
            border-radius: 24px;
            font-size: 1.15em;
            font-weight: bold;
            cursor: pointer;
            margin-top: 24px;
            margin-bottom: 8px;
            box-shadow: 0 2px 12px #1976d233;
            transition: background 0.2s, transform 0.2s;
            outline: none;
            display: block;
            width: 100%;
            max-width: 320px;
            margin-left: auto;
            margin-right: auto;
        }
        .btn-llamar:hover {
            background: linear-gradient(90deg, #1976d2 60%, #2196f3 100%);
            transform: translateY(-2px) scale(1.04);
        }
        .mensaje-ayuda {
            color: #4caf50;
            font-weight: bold;
            margin-top: 18px;
            display:none;
            text-align: center;
        }
        .epic-prep h1 {
            color: #1976d2;
            font-size: 2.3em;
            margin-bottom: 12px;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .epic-prep .motivador {
            color: #8d153a;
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
        .epic-prep p {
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
        /* Estrellas y rayos */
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
            .epic-prep { padding: 18px 2vw 12px 2vw; min-width: 0; border-radius: 16px; }
            .prep-anim { width: 80px; height: 80px; margin-bottom: 20px; }
            .epic-prep h1 { font-size: 1.2em; }
        }
    </style>
</head>
<body>
    <div class="epic-prep">
        <div class="prep-anim">
            <svg class="prep-svg" viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg">
                <!-- Estrellas animadas -->
                <polygon class="star" points="60,20 62,24 67,24 63,27 65,32 60,29 55,32 57,27 53,24 58,24"/>
                <polygon class="star" points="110,65 112,69 117,69 113,72 115,77 110,74 105,77 107,72 103,69 108,69"/>
                <polygon class="star" points="10,65 12,69 17,69 13,72 15,77 10,74 5,77 7,72 3,69 8,69"/>
                <!-- Rayos de energía -->
                <line class="ray" x1="60" y1="0" x2="60" y2="-10"/>
                <line class="ray" x1="120" y1="65" x2="130" y2="65"/>
                <line class="ray" x1="0" y1="65" x2="-10" y2="65"/>
            </svg>
        </div>
        <h1>¡Tu pedido está en preparación!</h1>
        <div class="motivador">Nuestro equipo está cocinando tu pedido con dedicación. ¡Ya falta poco para que lo disfrutes!</div>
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
        <button class="btn-llamar" id="btn-llamar">Llamar mesero</button>
        <div class="mensaje-ayuda" id="mensaje-ayuda">¡El mozo fue notificado y se acercará a tu mesa!</div>
    </div>
    <script>
    const idPedido = <?php echo json_encode($pedido['id_pedidos'] ?? null); ?>;

    if (idPedido) {
        // Polling cada 5 segundos para consultar el estado del pedido
        const intervalId = setInterval(function() {
            fetch('../api/verificar_estado_pedido.php?id_pedido=' + idPedido)
                .then(res => res.json())
                .then(data => {
                    if (data.ok) {
                        if (data.estado_pedido === 'Entregado') {
                            clearInterval(intervalId);
                            window.location.href = 'pedido_entregado.php?id_pedido=' + idPedido;
                        }
                    }
                })
                .catch(error => {
                    console.error("Error en el polling:", error);
                });
        }, 5000);
    }

    document.getElementById('btn-llamar').onclick = function() {
        fetch('../controladores/chango_controlador.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'accion=llamar_ayuda'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                document.getElementById('mensaje-ayuda').style.display = 'block';
            } else {
                alert('Error al llamar al mozo: ' + (data.mensaje || 'Intenta nuevamente.'));
            }
        });
    };
    </script>

    <?php include 'Compartidas/footer.php'; ?>
</body>
</html> 