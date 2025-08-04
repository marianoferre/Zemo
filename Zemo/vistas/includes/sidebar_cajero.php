<?php
// Asegurarse que $meserosActivos esté definido
if (!isset($meseros_activos)) {
    $meseros_activos = [];
}

// Obtener el nombre del archivo actual
$pagina_actual = basename($_SERVER['PHP_SELF']);

// Incluir el archivo de funciones
require_once __DIR__ . '/funciones.php';
?>

<aside class="menu-lateral">
    <div class="logo">
        <h2><i class="fas fa-hamburger"></i> Cajero</h2>
    </div>
    <nav class="navegacion">
        <a href="<?php echo BASE_URL; ?>vistas/cajero.php" class="elemento-nav <?php echo ($pagina_actual == 'cajero.php') ? 'activo' : ''; ?>">
            <i class="fas fa-th"></i> Mapa de Mesas
        </a>
        <a href="#" class="elemento-nav" id="btn-llamar-mesero">
            <i class="fas fa-bell"></i> Llamar Meseros
            <span class="badge-notificacion" id="contador-llamadas-meseros">0</span>
        </a>
        <a href="<?php echo BASE_URL; ?>vistas/gestion_pagos.php" class="elemento-nav <?php echo ($pagina_actual == 'gestion_pagos.php') ? 'activo' : ''; ?>">
            <i class="fas fa-credit-card"></i> Pagos y Pedidos
        </a>
        <?php if (isset($_SESSION['usuario']) && $_SESSION['usuario']['rol'] === 'admin'): ?>
            <a href="../Admin/contacto.php" class="elemento-nav <?php echo ($pagina_actual == 'contacto.php') ? 'activo' : ''; ?>">
                <i class="fas fa-envelope"></i> Contacto
            </a>
        <?php endif; ?>
    </nav>
    <!-- Botón de logout -->
    <div class="logout-container" style="position:absolute;bottom:20px;left:0;width:100%;text-align:center;">
        <hr class="sidebar-divider" style="border: none; border-top: 1px solid #eee; width: 80%; margin: 0 auto 10px auto;">
        <a href="../publico/logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i> Cerrar sesión
        </a>
    </div>
</aside>

<div class="overlay-panel-meseros" id="overlay-panel-meseros"></div>

<div class="panel-llamar-meseros" id="panel-llamar-meseros">

    <div class="panel-llamar-meseros__contenido">
        <div class="panel-llamar-meseros__header">
            <h2 class="panel-llamar-meseros__titulo">
                <i class="fas fa-bell"></i> Llamar Meseros
            </h2>
            <button class="panel-llamar-meseros__cerrar" id="btn-cerrar-panel-meseros" aria-label="Cerrar panel">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="panel-llamar-meseros__lista">
            <?php foreach ($meseros_activos as $mesero): ?>
                <div class="mesero-llamada" id_usuario="<?= htmlspecialchars($mesero['id_usuario'] ?? '') ?>">
                    <span class="mesero-llamada__nombre"><?= htmlspecialchars($mesero['nombre']) ?></span>
                    <span class="mesero-llamada__estado">
                        <i class="fas fa-bell mesero-llamada__icono"></i>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div> 