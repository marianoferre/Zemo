<?php 
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Definir los meseros activos (esto debería venir de la base de datos)



require_once '../controladores/mesa_controlador.php';
require_once '../controladores/asignacion_controlador.php';
require_once '../controladores/pedido_controlador.php';
require_once '../controladores/llamados_controlador.php';


$llamados_controlador = new LlamadosControlador();
$mesa_controlador = new MesaControlador();
$asignacion_controlador = new AsignacionControlador();
$pedido_controlador = new PedidoControlador();

$mesas = $mesa_controlador->obtener_mesas();
$mesas_libres = $mesa_controlador->obtener_mesas_libres();
$mesas_ocupadas = $mesa_controlador->obtener_mesas_ocupadas();
$meseros_activos = $asignacion_controlador->obtener_meseros_activos();
$llamadas_activas_por_mesa = $llamados_controlador->obtener_llamadas_activas();

require_once '../vistas/includes/sidebar_cajero.php'; 
?>



<!DOCTYPE html><html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión - Cajero</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../publico/css/style_cajero.css">
</head>
<body>


    <main class="contenido-principal">
    
        <section class="panel-control-filtros">
            <div class="filtros-mesas" style="width:100%;display:flex;align-items:center;flex-wrap:wrap;gap:20px;">
                <h1 style="margin:0 32px 0 0;font-size:1.5em;font-weight:600;flex-shrink:0;">Mapa de Mesas</h1>
                <button id="filtro-llamada-activa" class="btn-filtro" type="button">Solo llamadas activas</button>
                <label style="margin-left:10px;">Número de mesa: <input type="text" id="filtro-numero-mesa" placeholder="Buscar..."></label>
                <label style="margin-left:10px;">
                    Estado:
                    <select id="filtro-estado-ocupacion">
                        <option value="todas">Todas</option>
                        <option value="ocupada">Ocupadas</option>
                        <option value="libre">Libres</option>
                    </select>
                </label>
            </div>
          

        </section>

        <div class="mesas" id="contenedor-mesas">
      
        <?php foreach ($mesas as $mesa):

            // Obtener los meseros asignados a esta mesa. Esta función devuelve un ARRAY de meseros (o un array vacío).
            $meseros_asignados_mesa = $asignacion_controlador->obtener_meseros_asignados($mesa['id']);

            // Determinar si hay meseros asignados para controlar la visibilidad del bloque PHP
            $tiene_meseros_asignados = !empty($meseros_asignados_mesa);
    
            $estado_pedidos_mesa = $pedido_controlador->obtener_estado_mesa($mesa['id']);
            // Se muestra si la mesa está ocupada, tiene pedidos activos y NO todos están pagados.
            $mostrar_pago_pendiente = ($mesa['estado'] === 'ocupada' && $estado_pedidos_mesa['tiene_pedidos_activos'] && !$estado_pedidos_mesa['todos_pagados']);
        
            $data_estado_pago_valor = $mostrar_pago_pendiente ? 'pendiente' : 'pagado'; // o el valor que quieras para "no pendiente"

          
            $tiene_atencion_requerida = isset($llamadas_activas_por_mesa[$mesa['id']]);
            $tipo_llamada_cliente = $tiene_atencion_requerida ? htmlspecialchars($llamadas_activas_por_mesa[$mesa['id']]['tipo_llamada']) : '';
        
        ?>

<div class="mesa-individual tarjeta-mesa"

    data-id-mesa="<?= htmlspecialchars($mesa['id']) ?>"
    data-numero-mesa="<?= htmlspecialchars($mesa['numero_mesa']) ?>"
    data-estado-mesa="<?= htmlspecialchars($mesa['estado']) ?>"
    data-estado-pedido="servido"
    data-estado-cuenta="abierta"
    data-llamada-activa="<?= $tiene_atencion_requerida ? 'true' : 'false' ?>"
    data-tipo-llamada-cliente="<?= $tipo_llamada_cliente ?>"
    data-estado-pago="<?= htmlspecialchars($data_estado_pago_valor) ?>">
    <div class="indicador-estado"><i class="fas fa-chair"></i></div>
    <div class="info-mesa">
        <div class="numero-mesa">
            <span> Mesa <?= htmlspecialchars($mesa['numero_mesa']) ?></span>


    <?php
    // Calcular las condiciones para habilitar el botón "Cerrar Mesa"
    $puede_cerrar_mesa = ($mesa['estado'] === 'ocupada' &&
                          $estado_pedidos_mesa['todos_entregados'] &&
                          $estado_pedidos_mesa['todos_pagados']);
    ?>
            <button class="btn-cerrar-mesa"
            <?= $puede_cerrar_mesa ? '' : 'disabled' ?>
            title="<?= $puede_cerrar_mesa ? 'Cerrar mesa' : 'Pendientes de pago o entrega' ?>"
            data-id-mesa="<?= htmlspecialchars($mesa['id']) // Añadir data-id-mesa para uso en JS ?>">
        <i class="fas fa-door-closed"></i>
    </button>

        </div>

        <div class="detalles-mesa">
            <div class="meseros-asignados">
                <?php
                if ($tiene_meseros_asignados): // Si hay meseros asignados, iterar sobre ellos
                    foreach ($meseros_asignados_mesa as $mesero_asignado):
                        $id_mesero_asignado_actual = htmlspecialchars($mesero_asignado['id_usuario']);
                        $nombre_mesero_asignado_actual = htmlspecialchars($mesero_asignado['nombre']);
                ?>
                        <p class="mesero-item" data-id-mesero="<?= $id_mesero_asignado_actual ?>">
                            <i class="fas fa-user"></i>
                            <span class="nombre-mesero"><?= $nombre_mesero_asignado_actual ?></span>
                            <button class="btn-remover-mesero" title="Remover mesero" data-id-mesero="<?= $id_mesero_asignado_actual ?>">
                                <i class="fas fa-times"></i>
                            </button>
                        </p>
                <?php
                    endforeach;
                else: // Si no hay meseros asignados
                ?>
                    <?php endif; ?>
            </div>

            <div class="contenedor-asignacion">
                <button class="btn-asignar-mesero" title="Asignar mesero">
                    <i class="fas fa-plus"></i> Asignar mesero
                </button>
                <div class="menu-meseros" >
                    <?php if (empty($meseros_activos)): ?>
                        <p class="no-meseros-mensaje" style="padding: 10px; text-align: center; color: #888;">No hay meseros conectados.</p>
                    <?php else: ?>
                        <ul>
                            <?php foreach ($meseros_activos as $mesero): ?>
                            <li data-mesero="<?= htmlspecialchars($mesero['nombre']) ?>"
                                data-id-usuario="<?= htmlspecialchars($mesero['id_usuario']) ?>">
                                <?= htmlspecialchars($mesero['nombre']) ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <?php
                    
         ?>
            <span class="estado-pago pendiente" style="display: <?= $mostrar_pago_pendiente ? 'inline-block' : 'none'; ?>;">
                <i class="fas fa-clock"></i> Pago pendiente
            </span>

    
                   
    <p class="atencion-requerida" style="display: <?php echo isset($llamadas_activas_por_mesa[$mesa['id']]) ? 'block' : 'none'; ?>;">
        <i class="fas fa-exclamation-triangle"></i> ¡Atención requerida!
        <span class="tipo-llamada-texto">
            <?php
            // Solo mostrar el mensaje genérico, no el tipo específico de llamada
            echo '';
            ?>
        </span>
        <span class="llamada-activa-icono" title="Llamada activa"></span>
    </p>

          
        </div>
    </div>
</div>
<?php endforeach; ?>
        
            
    </main>

    <script src="../publico/js/sidebar_cajero.js"></script>
    <script src="../publico/js/cajero.js"></script>

    
    





    
</body>

</html>