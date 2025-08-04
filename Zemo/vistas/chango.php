<?php
session_start();
if (!isset($_SESSION['token_cliente'])) {
    header('Location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tu Chango</title>
    <link rel="stylesheet" href="../publico/css/cliente.css">
    <style>
        .chango-lista { margin: 30px auto; max-width: 600px; background: #fff; border-radius: 8px; box-shadow: 0 2px 8px #0001; padding: 24px; }
        .chango-item { display: flex; align-items: center; border-bottom: 1px solid #eee; padding: 12px 0; }
        .chango-item img { width: 60px; height: 60px; object-fit: cover; border-radius: 6px; margin-right: 16px; }
        .chango-item .info { flex: 1; }
        .chango-item .acciones { display: flex; align-items: center; }
        .chango-item .acciones button { margin: 0 6px; }
        .chango-total { text-align: right; font-size: 1.2em; margin-top: 18px; font-weight: bold; }
        .chango-vacio { text-align: center; color: #888; margin: 40px 0; }
        .btn-confirmar { background: #4caf50; color: #fff; border: none; padding: 12px 28px; border-radius: 4px; font-size: 1.1em; font-weight: bold; cursor: pointer; margin-top: 24px; float: right; }
    </style>
</head>
<body>
    <!-- Botón flotante para llamar al mozo -->
    <button id="btn-llamar-mesero" class="btn-llamar-mesero-fab-float" aria-label="Llamar al mozo" title="Llamar al mozo">
        <span class="icono-campana" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 2C9.243 2 7 4.243 7 7V8.068C4.721 9.165 3 11.828 3 15V18L1 20V21H23V20L21 18V15C21 11.828 19.279 9.165 17 8.068V7C17 4.243 14.757 2 12 2ZM12 4C13.654 4 15 5.346 15 7V8H9V7C9 5.346 10.346 4 12 4ZM5 15C5 12.243 7.243 10 10 10H14C16.757 10 19 12.243 19 15V18H5V15ZM12 22C10.897 22 10 21.103 10 20H14C14 21.103 13.103 22 12 22Z" fill="#fff"/>
            </svg>
        </span>
    </button>

    <header>
        <h1>Tu carrito</h1>
    </header>
    <main>
        <div class="carrito-contenedor">
            <div class="carrito-lista" id="chango-lista">
                <div class="chango-vacio" id="chango-vacio">El carrito está vacío.</div>
                <!-- Aquí se cargan los productos del carrito -->
            </div>
            <div class="carrito-total" id="chango-total">Total: $0.00</div>
            <div class="carrito-comentarios">
                <label for="comentario-pedido"><span style="margin-right:6px;">📝</span>¿Querés personalizar tu pedido? Escribí aquí tus preferencias (ej: sin cebolla, poco sal, etc.)</label>
                <textarea id="comentario-pedido" rows="3" placeholder="Ej: Sin cebolla, punto de cocción jugoso, etc."></textarea>
            </div>
            <div class="carrito-boton">
                <button class="btn-confirmar" id="btn-confirmar">Confirmar pedido</button>
            </div>
        </div>
    </main>
    <div id="modal-pago" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center;">
        <div style="background:#fff; padding:32px 24px; border-radius:8px; max-width:400px; width:90vw; margin:auto; box-shadow:0 4px 24px #0002; position:relative;">
            <h2 style="margin-top:0;">Selecciona un método de pago</h2>
            <form id="form-metodo-pago">
                <div id="lista-metodos-pago">
                    <!-- Aquí se cargan los métodos de pago -->
                </div>
                <button type="submit" style="margin-top:18px; background:#4caf50; color:#fff; border:none; padding:10px 22px; border-radius:4px; font-size:1em; font-weight:bold; cursor:pointer;">Confirmar pago</button>
            </form>
            <div id="mensaje-espera-pago" style="display:none; margin-top:18px; color:#4caf50; font-weight:bold;">¡Esperando validación de pago por el mozo!</div>
        </div>
    </div>
    <script src="../publico/js/chango.js"></script>
    <script>
    // FAB flotante: subir si el carrito está visible
    function ajustarFabCarrito() {
        var fab = document.getElementById('btn-llamar-mesero');
        var barra = document.getElementById('barra-carrito');
        if (fab && barra) {
            if (barra.style.display !== 'none' && barra.offsetHeight > 0) {
                fab.classList.add('fab-con-carrito');
            } else {
                fab.classList.remove('fab-con-carrito');
            }
        }
    }

    // Llamar al cargar y cada vez que se muestre/oculte el carrito
    setInterval(ajustarFabCarrito, 300);

    document.getElementById('btn-llamar-mesero').onclick = function() {
        fetch('../controladores/chango_controlador.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'accion=llamar_ayuda'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert('¡El mozo fue notificado y se acercará a tu mesa!');
            } else {
                alert('Error al llamar al mozo: ' + (data.mensaje || 'Intenta nuevamente.'));
            }
        })
        .catch(() => alert('Error de conexión al llamar al mozo.'));
    };
    </script>

    <?php include 'Compartidas/footer.php'; ?>
</body>
</html> 