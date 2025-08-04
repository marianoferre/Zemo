<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../publico/css/estilos.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/css/bootstrap-datepicker.min.css">
    <title>Panel Administrador</title>
</head>

<body>
    <div style="width: 100%; background: #fff; border-bottom: 1px solid #e0e0e0; padding: 10px 0; display: flex; align-items: center; justify-content: space-between; padding-left: 32px; padding-right: 32px;">
        <a href="index.php?accion=gestion_usuarios" style="display: flex; align-items: center; text-decoration: none;">
            <img src="../publico/img/logo.png" alt="Logo" style="height: 40px; margin-right: 12px;">
            <span style="font-size: 1.5em; font-weight: bold; color: #222; letter-spacing: 2px;">Zemo</span>
        </a>
        <a href="index.php?accion=ajustes_sistema" title="Ajustes del sistema" style="color: #222; font-size: 1.7em; display: flex; align-items: center;">
            <i class="fas fa-user-cog"></i>
        </a>
    </div>
    <div class="main">
        <div class="lateral">
            <h2><i class="fas fa-hamburger"></i> Menu de Administración</h2>
            <?php $accion_actual = $_GET['accion'] ?? ''; ?>
            <ul>
                <li><a href="index.php?accion=gestion_usuarios" class="<?php echo ($accion_actual == 'gestion_usuarios') ? 'activo' : ''; ?>"><i class="fas fa-users-cog"></i> Gestión de Usuarios</a></li>
                <li><a href="index.php?accion=gestion_menu" class="<?php echo ($accion_actual == 'gestion_menu') ? 'activo' : ''; ?>"><i class="fas fa-utensils"></i> Gestión de Menú</a></li>
                <li><a href="index.php?accion=gestion_mesas" class="<?php echo ($accion_actual == 'gestion_mesas') ? 'activo' : ''; ?>"><i class="fas fa-th"></i> Gestión de Mesas</a></li>
                <li><a href="index.php?accion=mostrar_informe" class="<?php echo ($accion_actual == 'mostrar_informe') ? 'activo' : ''; ?>"><i class="fas fa-chart-line"></i> Informe de Ventas</a></li>
                <li><a href="index.php?accion=ajustes_sistema" class="<?php echo ($accion_actual == 'ajustes_sistema') ? 'activo' : ''; ?>"><i class="fas fa-cogs"></i> Ajustes del Sistema</a></li>
                <li><a href="index.php?accion=contacto" class="<?php echo ($accion_actual == 'contacto') ? 'activo' : ''; ?>"><i class="fas fa-envelope"></i> Contacto</a></li>
            </ul>
            <div class="logout-container">
                <a href="../controladores/logout_controlador.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
            </div>
        </div>
        <div class="contenedor">
            <?php
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            if (!isset($_SESSION['bienvenida_mostrada'])) {
                $_SESSION['bienvenida_mostrada'] = true;
                $mostrar_bienvenida = true;
            } else {
                $mostrar_bienvenida = false;
            }
            ?>
            <?php if ($mostrar_bienvenida): ?>
                <h1>¡Bienvenido <?php echo htmlspecialchars($_SESSION['usuario']['nombre'] ?? 'Invitado'); ?>!</h1>
            <?php endif; ?>
            <div class="modulo">
