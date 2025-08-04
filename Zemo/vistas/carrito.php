<?php
session_start();
require_once '../modelos/CarritoModelo.php';
require_once '../modelos/producto_modelo.php';

if (!isset($_SESSION['usuario'])) {
    die('Acceso no autorizado');
}

$id_usuario = $_SESSION['usuario']['id'];
$id_carrito = isset($_GET['id']) ? intval($_GET['id']) : null;
if (isset($_GET['id_mesa'])) {
    $_SESSION['id_mesa'] = intval($_GET['id_mesa']);
} elseif (isset($_SESSION['mesa_actual'])) {
    $_SESSION['id_mesa'] = $_SESSION['mesa_actual'];
}
if (!$id_carrito) {
    die('ID de carrito no recibido');
}

$carritoModelo = new CarritoModelo();
$productos = $carritoModelo->obtenerProductos($id_carrito);

$productoModelo = new ProductoModelo();
$productosDisponibles = $productoModelo->obtenerTodos();
$categorias = $productoModelo->obtenerCategorias();

// Calcular total del carrito
$total = 0;
foreach ($productos as $p) {
    $total += $p['subtotal'];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito</title>
    <link rel="stylesheet" href="../publico/css/carrito.css?v=1.2">
</head>
<body>


<div class="container">
    <div class="productos-container">
        <a href="javascript:history.back()" class="volver-link">
            🔙 Volver
        </a>

        <h2>Agregar productos</h2>

        <!-- Mensajes de error -->
        <?php if (isset($_GET['error'])): ?>
            <div class="mensaje-error" style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb;">
                <?php if ($_GET['error'] === 'stock_insuficiente'): ?>
                    ⚠️ <strong>Error:</strong> No hay suficiente stock disponible para algunos productos en tu carrito. Por favor, reduce las cantidades o elimina productos sin stock.
                <?php else: ?>
                    ❌ <strong>Error:</strong> No se pudo confirmar el pedido. Por favor, intenta nuevamente.
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="filtros">
            <input type="text" id="busqueda" placeholder="Buscar producto..." onkeyup="filtrarProductos()">
            <select id="filtroCategoria" onchange="filtrarProductos()">
                <option value="">Todas las categorías</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="lista-productos">
            <?php
            // Separar productos en carrito y no en carrito
            $productosEnCarrito = [];
            $productosNoCarrito = [];
            $idsEnCarrito = array_map(function($p) { return $p['id_producto']; }, $productos);
            foreach ($productosDisponibles as $producto) {
                if (in_array($producto['id_producto'], $idsEnCarrito)) {
                    $productosEnCarrito[] = $producto;
                } else {
                    $productosNoCarrito[] = $producto;
                }
            }
            // Mostrar primero los del carrito, luego el resto
            foreach (array_merge($productosEnCarrito, $productosNoCarrito) as $producto):
                $productoEnCarrito = null;
                foreach ($productos as $p) {
                    if (intval($p['id_producto']) == intval($producto['id_producto'])) {
                        $productoEnCarrito = $p;
                        break;
                    }
                }
            ?>
                <div class="producto-item" data-id="<?= $producto['id_producto'] ?>" data-categoria="<?= htmlspecialchars($producto['categoria']) ?>">
                    <div class="producto-info">
                        <div class="nombre"><?= htmlspecialchars($producto['nombre']) ?></div>
                        <div class="categoria"><?= htmlspecialchars($producto['categoria']) ?></div>
                        <div class="descripcion"><?= htmlspecialchars($producto['descripcion']) ?></div>
                        <div class="stock-info" style="font-size: 0.9em; color: <?= $producto['stock'] > 0 ? '#28a745' : '#dc3545' ?>;">
                        </div>
                    </div>
                    <div class="producto-precio">
                        <span class="precio">$<?= number_format($producto['precio'], 0, ',', '.') ?></span>
                        <div class="producto-acciones">
                            <button class="boton-accion boton-sumar" data-id="<?= $producto['id_producto'] ?>" <?= $producto['stock'] <= 0 ? 'disabled' : '' ?>>
                                ➕
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="resumen-container" id="resumen-pedido">
        <div class="resumen-header">
            <h3>Resumen del Pedido</h3>
            <button id="toggle-resumen-btn" class="toggle-resumen-btn">
                <span class="chevron"></span>
            </button>
        </div>
        
        <ul id="resumen-lista-productos">
            <?php if (empty($productos)): ?>
                <li id="carrito-vacio-msg">El carrito está vacío.</li>
            <?php else: ?>
                <?php foreach ($productos as $producto): ?>
                    <li class="producto-item-resumen" data-id="<?= $producto['id_producto'] ?>">
                        <div class="producto-info">
                            <span class="nombre"><?= htmlspecialchars($producto['nombre']) ?></span>
                            <span class="precio">$<?= htmlspecialchars($producto['precio_unitario']) ?></span>
                        </div>
                        <div class="producto-acciones-resumen">
                            <?php if ($producto['cantidad'] > 1): ?>
                                <button class="boton-accion-resumen boton-restar-resumen" data-id="<?= $producto['id_producto'] ?>">➖</button>
                            <?php else: ?>
                                <button class="boton-accion-resumen boton-eliminar-resumen" data-id="<?= $producto['id_producto'] ?>">🗑️</button>
                            <?php endif; ?>
                            <span class="cantidad"><?= $producto['cantidad'] ?></span>
                            <button class="boton-accion-resumen boton-sumar-resumen" data-id="<?= $producto['id_producto'] ?>">➕</button>
                        </div>
                    </li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>

        <div class="resumen-footer">
            <div class="resumen-total">
                <span>Total:</span>
                <span id="total-carrito">$<?= htmlspecialchars($total) ?></span>
            </div>
            <form action="../controladores/confirmar_carrito_controlador.php" method="POST" onsubmit="return validarStockAntesDeConfirmar()">
                <input type="hidden" name="id_carrito" value="<?= $id_carrito ?>">
                <button type="submit" class="boton-confirmar" <?= empty($productos) ? 'disabled' : '' ?>>
                    ✅ Confirmar Pedido
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    const idCarrito = <?= $id_carrito ?>;

    function filtrarProductos() {
        const input = document.getElementById("busqueda").value.toLowerCase();
        const categoria = document.getElementById("filtroCategoria").value.toLowerCase();
        const items = document.querySelectorAll("#lista-productos .producto-item");

        items.forEach(item => {
            const nombre = item.querySelector(".nombre").textContent.toLowerCase();
            const cat = item.querySelector(".categoria").textContent.toLowerCase();
            const visibleNombre = nombre.includes(input);
            const visibleCategoria = categoria === "" || cat === categoria;

            item.style.display = (visibleNombre && visibleCategoria) ? "flex" : "none";
        });
    }

    function actualizarProductoUI(producto) {
        const idProducto = parseInt(producto.id_producto, 10);
        console.log(`UI: Actualizando producto ${idProducto}`);

        // 1. Actualizar item en la lista principal
        const itemPrincipal = document.querySelector(`.producto-item[data-id='${idProducto}']`);
        if (itemPrincipal) {
            const accionesEl = itemPrincipal.querySelector('.producto-acciones');
            if (producto.cantidad > 0) {
                 accionesEl.innerHTML = `
                    ${producto.cantidad > 1 ? `<button class="boton-accion boton-restar" data-id="${idProducto}">➖</button>` : `<button class="boton-accion boton-eliminar" data-id="${idProducto}">🗑️</button>`}
                    <span class="cantidad">${producto.cantidad}</span>
                    <button class="boton-accion boton-sumar" data-id="${idProducto}">➕</button>
                `;
            } else {
                 accionesEl.innerHTML = `
                    <button class="boton-accion boton-agregar" data-id="${idProducto}">➕</button>
                 `;
            }
        }
    }

    function actualizarResumenUI(data) {
        console.log('UI: Actualizando resumen completo');
        const resumenLista = document.getElementById('resumen-lista-productos');
        const totalCarritoEl = document.getElementById('total-carrito');
        const botonConfirmar = document.querySelector('.boton-confirmar');
        
        resumenLista.innerHTML = ''; // Limpiar
        
        if (data.productos.length > 0) {
            data.productos.forEach(p => {
                const li = document.createElement('li');
                li.className = 'producto-item-resumen';
                li.dataset.id = p.id_producto;
                li.innerHTML = `
                    <div class="producto-info">
                        <span class="nombre">${p.nombre}</span>
                        <span class="precio">$${Number(p.precio_unitario).toLocaleString('es-CO')}</span>
                    </div>
                    <div class="producto-acciones-resumen">
                        ${p.cantidad > 1 ? `<button class="boton-accion-resumen boton-restar-resumen" data-id="${p.id_producto}">➖</button>` : `<button class="boton-accion-resumen boton-eliminar-resumen" data-id="${p.id_producto}">🗑️</button>`}
                        <span class="cantidad">${p.cantidad}</span>
                        <button class="boton-accion-resumen boton-sumar-resumen" data-id="${p.id_producto}">➕</button>
                    </div>`;
                resumenLista.appendChild(li);
            });
            botonConfirmar.disabled = false;
        } else {
            resumenLista.innerHTML = '<li id="carrito-vacio-msg">El carrito está vacío.</li>';
            botonConfirmar.disabled = true;
        }

        totalCarritoEl.textContent = `$${Number(data.total).toLocaleString('es-CO')}`;
    }

    function actualizarInterfaz(data) {
        console.log("API response:", data);
        if (!data.ok) {
            alert("Error: " + (data.error || "Error desconocido"));
            return;
        }
        
        actualizarResumenUI(data);

        document.querySelectorAll('.producto-item').forEach(item => {
            const idItem = parseInt(item.dataset.id, 10);
            const productoEnCarrito = data.productos.find(p => parseInt(p.id_producto, 10) === idItem);
            actualizarProductoUI(productoEnCarrito || { id_producto: idItem, cantidad: 0 });
        });
    }

    function manejarAccionCarrito(accion, idProducto) {
        console.log(`Accion: ${accion}, Producto: ${idProducto}`);
        let apiUrl = '';
        
        if (accion === 'restar') {
            apiUrl = `../api/restar_producto_carrito.php`;
        } else {
            apiUrl = `../api/${accion}_producto_carrito_api.php`;
        }
        
        fetch(apiUrl, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `id_carrito=${idCarrito}&id_producto=${idProducto}`
        })
        .then(res => res.json())
        .then(data => actualizarInterfaz(data))
        .catch(err => {
            console.error('Error de Conexión:', err);
            alert('Ocurrió un error de conexión.');
        });
    }
    
    document.body.addEventListener('click', function(e) {
        const boton = e.target.closest('.boton-accion, .boton-accion-resumen');
        if (!boton || e.target.closest('form')) return;

        e.preventDefault();
        const idProducto = boton.dataset.id;
        let accion = '';

        if (boton.classList.contains('boton-sumar') || boton.classList.contains('boton-sumar-resumen') || boton.classList.contains('boton-agregar')) {
            accion = 'sumar';
        } else if (boton.classList.contains('boton-restar') || boton.classList.contains('boton-restar-resumen')) {
            accion = 'restar';
        } else if (boton.classList.contains('boton-eliminar') || boton.classList.contains('boton-eliminar-resumen')) {
            if (!confirm('¿Eliminar este producto del carrito?')) return;
            accion = 'eliminar';
        }

        if (accion && idProducto) {
            manejarAccionCarrito(accion, idProducto);
        }
    });

    function validarStockAntesDeConfirmar() {
        // Obtener todos los productos en el carrito
        const productosEnCarrito = document.querySelectorAll('.producto-item-resumen');
        let stockInsuficiente = false;
        let mensajeError = '';

        productosEnCarrito.forEach(item => {
            const idProducto = item.dataset.id;
            const cantidad = parseInt(item.querySelector('.cantidad').textContent);
            const stockInfo = document.querySelector(`.producto-item[data-id='${idProducto}'] .stock-info`);
            
            if (stockInfo) {
                const stockTexto = stockInfo.textContent;
                const stockDisponible = parseInt(stockTexto.match(/\d+/)[0]);
                
                if (cantidad > stockDisponible) {
                    stockInsuficiente = true;
                    const nombreProducto = item.querySelector('.nombre').textContent;
                    mensajeError += `- ${nombreProducto}: Stock disponible ${stockDisponible}, cantidad solicitada ${cantidad}\n`;
                }
            }
        });

        if (stockInsuficiente) {
            alert('❌ Stock insuficiente para los siguientes productos:\n\n' + mensajeError + '\nPor favor, ajusta las cantidades antes de confirmar el pedido.');
            return false;
        }

        return confirm('¿Estás seguro de que quieres confirmar este pedido?');
    }

    const resumenPedidoEl = document.getElementById('resumen-pedido');
    const toggleBtn = document.getElementById('toggle-resumen-btn');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => resumenPedidoEl.classList.toggle('expanded'));
    }
</script>
</body>
</html>
