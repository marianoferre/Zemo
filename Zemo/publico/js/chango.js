// Cargar el chango al iniciar
function cargarChango() {
    fetch('../controladores/chango_controlador.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'accion=obtener'
    })
        .then(res => res.json())
        .then(data => {
            mostrarChango(data.data || []);
        });
}

function mostrarChango(productos) {
    const lista = document.getElementById('chango-lista');
    const vacio = document.getElementById('chango-vacio');
    const totalDiv = document.getElementById('chango-total');
    // Botón de volver al menú SIEMPRE visible
    let btnVolver = document.getElementById('btn-volver-menu');
    if (!btnVolver) {
        btnVolver = document.createElement('button');
        btnVolver.id = 'btn-volver-menu';
        btnVolver.className = 'btn-llamar-mesero-fixed btn-volver-menu';
        btnVolver.innerHTML = '<span style="font-size:1.2em;vertical-align:middle;">&#8592;</span> Volver al menú';
        btnVolver.style.position = 'static';
        btnVolver.style.marginBottom = '16px';
        btnVolver.onclick = function () {
            window.location.href = '../vistas/cliente.php';
        };
        // Insertar el botón al principio del contenedor del carrito
        const carritoContenedor = document.querySelector('.carrito-contenedor');
        if (carritoContenedor) {
            carritoContenedor.insertBefore(btnVolver, carritoContenedor.firstChild);
        }
    }
    btnVolver.style.display = 'block';
    lista.querySelectorAll('.carrito-item').forEach(e => e.remove());
    let total = 0;
    let cantidadTotal = 0;
    if (productos.length === 0) {
        vacio.style.display = 'block';
        totalDiv.textContent = 'Total: $0.00';
        return;
    }
    vacio.style.display = 'none';
    productos.forEach(prod => {
        const div = document.createElement('div');
        div.className = 'carrito-item';
        div.innerHTML = `
            <img src="../publico/img/${prod.img}" alt="${prod.nombre}">
            <div class="info">
                <strong>${prod.nombre}</strong><br>
                <span>Precio: $${parseFloat(prod.precio_unitario).toFixed(2)}</span>
            </div>
            <div class="acciones">
                <button class="restar">–</button>
                <span class="cantidad">${prod.cantidad}</span>
                <button class="sumar">+</button>
            </div>
        `;
        // Acciones
        div.querySelector('.sumar').onclick = () => actualizarCantidad(prod.id_producto, parseInt(prod.cantidad) + 1);
        div.querySelector('.restar').onclick = () => {
            if (prod.cantidad > 1) {
                actualizarCantidad(prod.id_producto, parseInt(prod.cantidad) - 1);
            } else if (prod.cantidad === 1) {
                actualizarCantidad(prod.id_producto, 0);
            }
        };
        lista.appendChild(div);
        total += prod.cantidad * prod.precio_unitario;
        cantidadTotal += prod.cantidad;
    });
    totalDiv.textContent = `Total: $${total.toFixed(2)}`;
    // Botón vaciar carrito
    let btnVaciar = document.getElementById('btn-vaciar-carrito');
    if (!btnVaciar) {
        btnVaciar = document.createElement('button');
        btnVaciar.id = 'btn-vaciar-carrito';
        btnVaciar.textContent = 'Vaciar carrito';
        btnVaciar.className = 'btn-vaciar-carrito';
        totalDiv.parentNode.insertBefore(btnVaciar, totalDiv.nextSibling);
        btnVaciar.onclick = function () {
            fetch('../controladores/chango_controlador.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'accion=vaciar'
            })
                .then(res => res.json())
                .then(() => cargarChango());
        };
    }
    btnVaciar.style.display = 'block';
}

function actualizarCantidad(id_producto, cantidad) {
    fetch('../controladores/chango_controlador.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `accion=actualizar&id_producto=${id_producto}&cantidad=${cantidad}`
    })
        .then(res => res.json())
        .then(() => cargarChango());
}

function eliminarProducto(id_producto) {
    fetch('../controladores/chango_controlador.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `accion=eliminar&id_producto=${id_producto}`
    })
        .then(res => res.json())
        .then(() => cargarChango());
}

// Función para insertar el botón de volver al menú
function insertarBotonVolverMenu() {
    if (document.getElementById('btn-volver-menu')) return;
    const carritoContenedor = document.querySelector('.carrito-contenedor');
    if (carritoContenedor) {
        let btnVolver = document.createElement('button');
        btnVolver.id = 'btn-volver-menu';
        btnVolver.className = 'btn-llamar-mesero-fixed btn-volver-menu';
        btnVolver.innerHTML = '<span style="font-size:1.2em;vertical-align:middle;">&#8592;</span> Volver al menú';
        btnVolver.style.position = 'static';
        btnVolver.style.marginBottom = '16px';
        btnVolver.onclick = function () {
            window.location.href = '../vistas/cliente.php';
        };
        carritoContenedor.insertBefore(btnVolver, carritoContenedor.firstChild);
        btnVolver.style.display = 'block';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // Intentar insertar el botón inmediatamente
    insertarBotonVolverMenu();
    // Usar MutationObserver para asegurarse de que el botón se agregue cuando el contenedor aparezca
    const observer = new MutationObserver(() => {
        insertarBotonVolverMenu();
    });
    observer.observe(document.body, { childList: true, subtree: true });
    cargarChango();
    document.getElementById('btn-confirmar').onclick = function () {
        // Obtener comentario
        const comentario = document.getElementById('comentario-pedido').value.trim();
        // Enviar pedido y comentario al backend
        fetch('../controladores/chango_controlador.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `accion=confirmar_pedido&comentario=${encodeURIComponent(comentario)}`
        })
            .then(res => res.json())
            .then(data => {
                if (data.exito) {
                    // Mostrar modal de métodos de pago
                    mostrarModalPago();
                } else {
                    alert('Error al confirmar el pedido: ' + (data.mensaje || 'Intenta nuevamente.'));
                }
            })
            .catch(() => alert('Error de conexión al confirmar el pedido.'));
    };

    // Modal de pago
    function mostrarModalPago() {
        const modal = document.getElementById('modal-pago');
        const lista = document.getElementById('lista-metodos-pago');
        const form = document.getElementById('form-metodo-pago');
        const mensajeEspera = document.getElementById('mensaje-espera-pago');
        modal.style.display = 'flex';
        mensajeEspera.style.display = 'none';
        lista.innerHTML = '<div>Cargando métodos de pago...</div>';
        // Botón de cerrar modal dentro de la lista de métodos de pago
        let btnCerrar = document.getElementById('btn-cerrar-modal-pago');
        if (!btnCerrar) {
            btnCerrar = document.createElement('button');
            btnCerrar.id = 'btn-cerrar-modal-pago';
            btnCerrar.innerHTML = '&#10005;'; // X
            btnCerrar.title = 'Cerrar';
            btnCerrar.style.background = 'transparent';
            btnCerrar.style.border = 'none';
            btnCerrar.style.fontSize = '1.7em';
            btnCerrar.style.cursor = 'pointer';
            btnCerrar.style.color = '#1976d2';
            btnCerrar.style.marginLeft = 'auto';
            btnCerrar.style.display = 'flex';
            btnCerrar.style.alignItems = 'center';
            btnCerrar.style.justifyContent = 'flex-end';
            btnCerrar.onclick = function (e) {
                e.preventDefault();
                modal.style.display = 'none';
                if (form) form.reset();
                // Eliminar el listener de submit para evitar duplicados
                form.onsubmit = null;
            };
            let headerMetodos = document.createElement('div');
            headerMetodos.style.display = 'flex';
            headerMetodos.style.alignItems = 'center';
            headerMetodos.appendChild(btnCerrar);
            lista.parentNode.insertBefore(headerMetodos, lista);
        }
        btnCerrar.style.display = 'flex';
        // Obtener métodos de pago habilitados
        fetch('../controladores/chango_controlador.php?accion=metodos_pago')
            .then(res => res.json())
            .then(data => {
                if (data.success && Array.isArray(data.data) && data.data.length > 0) {
                    lista.innerHTML = data.data.map(m =>
                        `<label style='display:block;margin-bottom:8px;'><input type='radio' name='metodo_pago' value='${m.id_metodo_pago}'> ${m.descripcion}</label>`
                    ).join('');
                } else {
                    lista.innerHTML = '<div>No hay métodos de pago disponibles.</div>';
                }
            });
        // Eliminar cualquier listener anterior para evitar duplicados
        form.onsubmit = null;
        // Confirmar método de pago
        form.onsubmit = function (e) {
            e.preventDefault();
            const metodo = form.metodo_pago ? form.metodo_pago.value : '';
            if (!metodo) {
                alert('Selecciona un método de pago.');
                return;
            }
            // Obtener el total del pedido desde el DOM
            let total = 0;
            const totalDiv = document.getElementById('chango-total');
            if (totalDiv) {
                const match = totalDiv.textContent.match(/\$([0-9.,]+)/);
                if (match) total = parseFloat(match[1].replace(',', '.'));
            }
            // Deshabilitar el botón para evitar doble submit
            const btnSubmit = form.querySelector('button[type="submit"]');
            if (btnSubmit) btnSubmit.disabled = true;
            if (metodo === '2') { // Mercado Pago
                // Cerrar el modal de pago
                const modal = document.getElementById('modal-pago');
                if (modal) modal.style.display = 'none';
                fetch('../controladores/crear_preferencia_mp.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'total=' + encodeURIComponent(total)
                })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success && data.init_point) {
                            window.location.href = data.init_point;
                        } else {
                            alert('Error al iniciar el pago con Mercado Pago: ' + (data.mensaje || 'Intenta nuevamente.'));
                            if (btnSubmit) btnSubmit.disabled = false;
                        }
                    })
                    .catch(() => {
                        alert('Error de conexión con Mercado Pago.');
                        if (btnSubmit) btnSubmit.disabled = false;
                    });
                return false; // CORTA el submit para Mercado Pago
            }
            // Registrar pago y llamado al mozo para otros métodos
            fetch('../controladores/chango_controlador.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `accion=registrar_pago&metodo_pago=${encodeURIComponent(metodo)}`
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = '../vistas/mozo_camino.php';
                    } else {
                        alert('Error al registrar el pago: ' + (data.mensaje || 'Intenta nuevamente.'));
                        if (btnSubmit) btnSubmit.disabled = false;
                    }
                })
                .catch(() => {
                    alert('Error de conexión al registrar el pago.');
                    if (btnSubmit) btnSubmit.disabled = false;
                });
        };
    }
}); 