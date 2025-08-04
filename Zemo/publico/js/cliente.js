// Carrito en memoria
let carrito = {};

// Limpiar el carrito al cargar la página para evitar residuos
window.onload = function () {
    carrito = {};
    sincronizarCarritoDesdeBackend();
};

// Función para actualizar la barra flotante
function actualizarBarraCarrito() {
    const barra = document.getElementById('barra-carrito');
    const cantidadSpan = document.getElementById('barra-cantidad');
    const totalSpan = document.getElementById('barra-total');
    let cantidad = 0;
    let total = 0;
    for (const id in carrito) {
        cantidad += carrito[id].cantidad;
        total += carrito[id].cantidad * carrito[id].precio;
    }
    cantidadSpan.textContent = cantidad;
    totalSpan.textContent = total.toFixed(2);
    if (cantidad > 0) {
        barra.style.display = 'flex';
    } else {
        barra.style.display = 'none';
    }
}

// Función para actualizar la cantidad en el HTML
function actualizarCantidadHTML(id) {
    const span = document.querySelector('.cantidad[data-id="' + id + '"]');
    if (span) {
        span.textContent = carrito[id] ? carrito[id].cantidad : 0;
    }
}

// Manejar clicks en los botones + y –
document.addEventListener('DOMContentLoaded', function () {
    const idsVistos = new Set();
    document.querySelectorAll('.producto-card').forEach(function (prodDiv) {
        const id = prodDiv.querySelector('.cantidad').getAttribute('data-id');
        // Evitar listeners duplicados por data-id repetido
        if (idsVistos.has(id)) return;
        idsVistos.add(id);
        const nombre = prodDiv.querySelector('h3').textContent;
        const precio = parseFloat(prodDiv.querySelector('.precio').textContent.replace('$', ''));
        // Botón sumar
        prodDiv.querySelector('.sumar').addEventListener('click', function () {
            // Verificar si el producto está deshabilitado
            const productoCard = this.closest('.producto-card');
            if (productoCard.style.opacity === '0.5' || this.disabled) {
                return; // No hacer nada si el producto está deshabilitado
            }
            
            if (!carrito[id]) {
                carrito[id] = { nombre, precio, cantidad: 0 };
            }
            carrito[id].cantidad += 1;
            actualizarCantidadHTML(id);
            actualizarBarraCarrito();
            // Si el producto no estaba, usar 'agregar', si ya estaba, usar 'actualizar'
            const accion = (carrito[id].cantidad === 1) ? 'agregar' : 'actualizar';
            fetch('../controladores/chango_controlador.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `accion=${accion}&id_producto=${id}&cantidad=${carrito[id].cantidad}`
            });
        });
        // Botón restar
        prodDiv.querySelector('.restar').addEventListener('click', function () {
            // Verificar si el producto está deshabilitado
            const productoCard = this.closest('.producto-card');
            if (productoCard.style.opacity === '0.5' || this.disabled) {
                return; // No hacer nada si el producto está deshabilitado
            }
            
            if (carrito[id] && carrito[id].cantidad > 0) {
                carrito[id].cantidad -= 1;
                if (carrito[id].cantidad === 0) {
                    // Eliminar del carrito en memoria y en la BD
                    delete carrito[id];
                    actualizarCantidadHTML(id);
                    actualizarBarraCarrito();
                    fetch('../controladores/chango_controlador.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `accion=eliminar&id_producto=${id}`
                    });
                } else {
                    actualizarCantidadHTML(id);
                    actualizarBarraCarrito();
                    fetch('../controladores/chango_controlador.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `accion=actualizar&id_producto=${id}&cantidad=${carrito[id].cantidad}`
                    });
                }
            }
        });
        // Inicializar la cantidad en el HTML en 0
        actualizarCantidadHTML(id);
    });

    // Botón "Ver carrito" redirige a la vista chango
    document.getElementById('btn-ver-carrito').addEventListener('click', function () {
        window.location.href = '../vistas/chango.php';
    });
});

// Sincronizar el carrito visual con el backend
function sincronizarCarritoDesdeBackend() {
    fetch('../controladores/chango_controlador.php?accion=obtener')
        .then(res => res.json())
        .then(data => {
            if (data.success && Array.isArray(data.data)) {
                carrito = {};
                data.data.forEach(item => {
                    carrito[item.id_producto] = {
                        nombre: item.nombre,
                        precio: parseFloat(item.precio_unitario),
                        cantidad: parseInt(item.cantidad)
                    };
                });
                actualizarBarraCarrito();
                // Actualizar cantidades en el HTML
                for (const id in carrito) {
                    actualizarCantidadHTML(id);
                }
            } else {
                carrito = {};
                actualizarBarraCarrito();
            }
        });
} 