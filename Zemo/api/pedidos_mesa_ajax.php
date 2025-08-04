<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: text/html; charset=utf-8');

// Verificar si el usuario está logueado y tiene rol de mesero
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'mesero') {
    echo "<p style='color: red;'>Error: No autorizado</p>";
    exit;
}

try {
    require_once '../modelos/pedido_modelo.php';
    
    $id_mesa = isset($_GET['id_mesa']) ? intval($_GET['id_mesa']) : 0;
    
    if ($id_mesa <= 0) {
        echo "<p style='color: red;'>Error: ID de mesa inválido</p>";
        exit;
    }

    $pedidoModelo = new PedidoModelo();
    $pedidos = $pedidoModelo->obtenerPedidosPorMesa($id_mesa);
    
    if (empty($pedidos)) {
        echo "<p style='color: #666; font-style: italic;'>No hay pedidos activos en esta mesa.</p>";
        exit;
    }

    $pedidosActivos = false;
    
    foreach ($pedidos as $pedido) {
        if ($pedido['estado'] === 'Entregado') continue;
        
        $pedidosActivos = true;
        
        echo "<li 
            onclick=\"window.location.href='../vistas/detalle_pedido.php?id={$pedido['id_pedidos']}'\" 
            style='cursor: pointer; margin-bottom: 8px; padding: 5px; border-radius: 4px;' 
            onmouseover=\"this.style.backgroundColor='#f0f0f0'\" 
            onmouseout=\"this.style.backgroundColor='transparent'\"
        >";
        echo "Pedido #{$pedido['id_pedidos']} - Estado: {$pedido['estado']} - Total: \$ {$pedido['total']} ";

        if ($pedido['estado'] === 'Listo para entregar') {
            echo "<div class='entregar-btn-container'>
                <form action='../controladores/entregar_pedido_controlador.php' method='POST' onclick='event.stopPropagation();'>
                    <input type='hidden' name='id_pedido' value='{$pedido['id_pedidos']}'>
                    <button type='submit' class='entregar-btn-ajax'>Entregar</button>
                </form>
            </div>";
        }

        if ($pedido['estado'] === 'En preparación') {
            echo " ⏳ En cocina...";
        }

        echo "</li>";
    }
    
    if (!$pedidosActivos) {
        echo "<p style='color: #666; font-style: italic;'>No hay pedidos activos en esta mesa.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error al cargar pedidos: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>