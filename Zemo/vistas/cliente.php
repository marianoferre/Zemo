<?php
session_start();
if (!isset($_SESSION['token_cliente'])) {
    header('Location: ../index.php');
    exit;
}

require_once '../modelos/conexion.php';
$conexion = (new Conexion())->conectar();
$id_mesa = isset($_SESSION['id_mesa']) ? intval($_SESSION['id_mesa']) : 0;
$existe_mesa = false;
if ($id_mesa > 0) {
    $stmt = $conexion->prepare('SELECT id FROM mesa WHERE id = ?');
    $stmt->bind_param('i', $id_mesa);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $existe_mesa = true;
    }
    $stmt->close();
}
$conexion->close();
if (!$existe_mesa) {
    header('Location: ../index.php?error=mesa_no_valida');
    exit;
}

require_once '../modelos/ProductoModelo.php';
$productoModelo = new ProductoModelo();
$productos = $productoModelo->obtenerTodos();
// Agrupar por categoría
$menu = [];
foreach ($productos as $prod) {
    $menu[$prod['categoria']][] = $prod;
}
$categorias = array_keys($menu);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menú - Restaurante</title>
    <link rel="stylesheet" href="../publico/css/cliente.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <style>
    header {
        background: url('../publico/img/header_bg.jpg') center center/cover no-repeat;
        min-height: 220px;
        display: flex;
        flex-direction: column;
        align-items: stretch;
        justify-content: flex-start;
        padding: 0 24px;
        border-bottom-left-radius: 0.8em;
        border-bottom-right-radius: 0.8em;
        box-shadow: 0 2px 16px #0002;
        position: relative;
        font-family: 'Poppins', Arial, sans-serif;
    }
    .header-logo {
        width: 90px;
        margin-top: 18px;
        margin-bottom: 0;
        margin-left: 0;
        display: flex;
        align-items: center;
        font-size: 3.2em;
        color: #fff;
        text-shadow: 0 2px 8px #0008;
    }
    .header-title-container {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 120px;
        width: 100%;
    }
    header h1 {
        color: #fff;
        font-size: 2.8em;
        font-weight: 800;
        margin: 0;
        text-shadow: 0 2px 8px #0008;
        text-align: center;
        width: 100%;
        font-family: 'Poppins', Arial, sans-serif;
        letter-spacing: 0.5px;
        line-height: 1.1;
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
    }
    @media (max-width: 600px) {
        header {
            min-height: 140px;
            padding: 0 10px;
        }
        .header-logo {
            width: 64px;
            margin-top: 10px;
            font-size: 2.1em;
        }
        .header-title-container {
            min-height: 70px;
        }
        header h1 {
            font-size: 1.6em;
        }
    }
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
        <div class="header-logo">
            <i class="fas fa-hamburger"></i>
        </div>
        <div class="header-title-container">
            <h1>¡Bienvenido!</h1>
        </div>
    </header>

    <!-- Carrusel/tabs de categorías -->
    <nav class="categorias-tabs">
        <button class="tab-categoria active" data-categoria="Todos">Todos</button>
        <?php foreach ($categorias as $cat): ?>
            <button class="tab-categoria" data-categoria="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></button>
        <?php endforeach; ?>
    </nav>

    <main>
        <div class="productos-lista" id="productos-lista">
            <?php if (!empty($menu)): ?>
                <?php foreach ($menu as $categoria => $items): ?>
                    <?php foreach ($items as $item): ?>
                        <div class="producto-card" data-categoria="<?php echo htmlspecialchars($categoria); ?>" <?= $item['stock'] <= 0 ? 'style="opacity: 0.5; pointer-events: none;"' : '' ?>>
                            <div class="imagen-plato">
                                <?php if (!empty($item['img'])): ?>
                                    <img src="../publico/img/<?php echo htmlspecialchars($item['img']); ?>" alt="<?php echo htmlspecialchars($item['nombre']); ?>">
                                <?php else: ?>
                                    <img src="../publico/img/no_disponible.jpg" alt="Imagen no disponible">
                                <?php endif; ?>
                            </div>
                            <div class="producto-info">
                                <h3><?php echo htmlspecialchars($item['nombre']); ?></h3>
                                <p class="desc"><?php echo htmlspecialchars($item['descripcion']); ?></p>
                                <p class="precio">$<?php echo number_format($item['precio'], 2); ?></p>
                                <?php if ($item['stock'] <= 0): ?>
                                    <p style="color:rgb(7, 6, 6) ; font-weight: bold; margin-bottom: 8px;">No disponible</p>
                                <?php endif; ?>
                                <div class="acciones">
                                    <button class="restar" <?= $item['stock'] <= 0 ? 'disabled' : '' ?>>–</button>
                                    <span class="cantidad" data-id="<?php echo htmlspecialchars($item['id_producto']); ?>">0</span>
                                    <button class="sumar" <?= $item['stock'] <= 0 ? 'disabled' : '' ?>>+</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No se encontraron productos en el menú.</p>
            <?php endif; ?>
        </div>
    </main>

    <script src="../publico/js/cliente.js"></script>
    <script src="../publico/js/general.js"></script>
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

    // Carrusel/tabs de categorías
    document.querySelectorAll('.tab-categoria').forEach(btn => {
        btn.onclick = function() {
            document.querySelectorAll('.tab-categoria').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            const cat = this.getAttribute('data-categoria');
            document.querySelectorAll('.producto-card').forEach(card => {
                if (cat === 'Todos' || card.getAttribute('data-categoria') === cat) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        };
    });
    </script>

    <div id="barra-carrito" style="display:none; position:fixed; bottom:0; left:0; width:100%; background:#222; color:#fff; padding:12px 16px; box-shadow:0 -2px 8px rgba(0,0,0,0.15); z-index:1000; display:flex; align-items:center; justify-content:space-between;">
        <div>
            <span id="barra-cantidad">0</span> producto(s) | Total: $<span id="barra-total">0.00</span>
        </div>
        <button id="btn-ver-carrito">Ver carrito</button>
    </div>

    <?php include 'Compartidas/footer.php'; ?>
    <footer class="footer-cliente">
    <div class="footer-content">
        <div class="footer-section">
            <h3>¡Síguenos en redes sociales!</h3>
            <p>Mantente al día con nuestras novedades, promociones y deliciosos platos</p>
        </div>
        <div class="footer-social">
            <a href="https://instagram.com" target="_blank" class="social-link instagram" aria-label="Síguenos en Instagram">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                </svg>
            </a>
            <a href="https://facebook.com" target="_blank" class="social-link facebook" aria-label="Síguenos en Facebook">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                </svg>
            </a>
            <a href="https://twitter.com" target="_blank" class="social-link twitter" aria-label="Síguenos en X">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                </svg>
            </a>
        </div>
        <div class="footer-info">
            <p>&copy; 2025 Zemo. Todos los derechos reservados.</p>
        </div>
    </div>
</footer>
</body>
</html>