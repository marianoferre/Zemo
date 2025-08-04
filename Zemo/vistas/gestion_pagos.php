<?php
session_start();

// Verificar si el usuario está logueado y tiene rol de cajero
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'cajero') {
    header('Location: ../publico/login.php');
    exit;
}

// Cargar controladores y datos necesarios para el sidebar
require_once '../controladores/asignacion_controlador.php';
$asignacion_controlador = new AsignacionControlador();
$meseros_activos = $asignacion_controlador->obtener_meseros_activos();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Pagos y Pedidos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../publico/css/style_cajero.css">
</head>
<body>
    <?php 
    
    include './includes/sidebar_cajero.php'; 
    ?>

    <main class="contenido-principal">
        <h1 style="font-size: 1.8em; color: var(--color-texto); margin-bottom: 25px; border-bottom: 2px solid var(--color-principal); padding-bottom: 10px;">
            <i class="fas fa-credit-card"></i> Gestión de Pagos y Pedidos
        </h1>

        <section class="filtros-gestion-pagos">
            <label for="buscar"><i class="fas fa-search"></i></label>
            <input type="search" id="buscar" placeholder="Buscar pedido o mesa...">
            <label for="filtro-estado">Estado:</label>
            <select id="filtro-estado">
                <option value="todos">Todos</option>
                <option value="espera">En espera</option>
                <option value="pendiente">Pendientes</option>
                <option value="pagado">Pagados</option>
                <option value="cancelado">Cancelados</option>
            </select>
        </section>

        <section class="tarjetas-pedidos" id="tarjetas-pedidos">
            <div class="tarjeta-encabezado">
                <div class="info-pedido">
                    <span><i class="fas fa-hashtag"></i> <b>Pedido N°</b></span>
                    <span><i class="fas fa-chair"></i> <b>Mesa N°: </b></span>
                    <span><i></i> <b>Monto</b></span>
                    <span><i class="fas fa-info-circle"></i> <b>Estado de Pago</b></span>
                    <span><i class="fas fa-utensils"></i> <b>Estado Preparación</b></span>
                </div>
            </div>

            <div class="contenedor-tarjetas" id="contenedor-tarjetas">
                
            </div>
        </section>
    </main>

    <div class="modal" id="modal-detalle">
        <div class="modal-contenido">
            <span class="modal-cerrar" id="cerrar-detalle">&times;</span>
            <div class="modal-titulo"><i class="fas fa-receipt"></i> Detalle del Pedido</div>
            <div id="detalle-productos"></div>
            <div class="seccion-pago">
                <div style="margin-bottom:10px;"><b>Registrar pago</b></div>
                <div class="campo-pago">
                    <label for="metodo-pago-modal">Método de pago:</label>
                    <select id="metodo-pago-modal">
                        <option value="">Seleccionar</option>
                    </select>
                </div>
                <div class="campo-pago">
                    <label for="monto-recibido">Monto recibido:</label>
                    <input type="number" id="monto-recibido" min="0" step="0.01" placeholder="0.00" disabled>
                </div>
                <div class="campo-pago" id="campo-vuelto" style="display: none;">
                    <label for="vuelto-calculo">Vuelto:</label>
                    <span id="vuelto-calculo" class="vuelto-valor">$0.00</span>
                </div>
            </div>
            <div class="modal-acciones">
                <button class="btn-accion-pedido" id="btn-registrar-pago" disabled><i class="fas fa-check"></i> Registrar pago</button>
                <button class="btn-accion-pedido" id="btn-cancelar-pedido" style="background:#e53935;"><i class="fas fa-times"></i> Cancelar pedido</button>
                <button class="btn-accion-pedido" id="btn-cerrar-modal-detalle" style="background:#888;"><i class="fas fa-times-circle"></i> Cerrar</button>
            </div>
        </div>
    </div>

    <div class="modal" id="modal-recibo">
        <div class="modal-contenido">
            <span class="modal-cerrar" id="cerrar-recibo">&times;</span>
            <div class="modal-titulo"><i class="fas fa-print"></i> Recibo</div>
            <div class="recibo" id="recibo-contenido"></div>
            <div class="modal-acciones">
                <button class="btn-accion-pedido" id="btn-imprimir"><i class="fas fa-print"></i> Imprimir</button>
                <button class="btn-accion-pedido" id="btn-cerrar-modal-recibo" style="background:#888;"><i class="fas fa-times-circle"></i> Cerrar</button>
            </div>
        </div>
    </div>

    <script src="../publico/js/sidebar_cajero.js"></script>
    <script src="../publico/js/gestion_pagos.js"></script>
</body>
</html> 