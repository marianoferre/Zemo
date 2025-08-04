// publico/js/gestion_pagos.js

document.addEventListener('DOMContentLoaded', function() {
    const contenedorTarjetas = document.getElementById('contenedor-tarjetas');
    const modalDetalle = document.getElementById('modal-detalle');
    const modalRecibo = document.getElementById('modal-recibo');
    const cerrarDetalleX = document.getElementById('cerrar-detalle');
    const btnCerrarModalDetalle = document.getElementById('btn-cerrar-modal-detalle');
    const cerrarReciboX = document.getElementById('cerrar-recibo');
    const btnCerrarModalRecibo = document.getElementById('btn-cerrar-modal-recibo');

    function abrirModal(modal) {
        if (modal) modal.classList.add('activo');
    }
    function cerrarModal(modal) {
        if (modal) modal.classList.remove('activo');
    }

    // Variables para almacenar todos los pedidos y aplicar filtros
    let todosLosPedidos = [];
    let pedidosFiltrados = [];

    // Función para aplicar filtros
    function aplicarFiltros() {
        const filtroBusqueda = document.getElementById('buscar').value.toLowerCase();
        const filtroEstado = document.getElementById('filtro-estado').value;
        
        pedidosFiltrados = todosLosPedidos.filter(pedido => {
            // Filtro por búsqueda (número de pedido o mesa)
            const cumpleBusqueda = !filtroBusqueda || 
                String(pedido.id_pedidos).includes(filtroBusqueda) ||
                String(pedido.numero_mesa).includes(filtroBusqueda);
            
            // Filtro por estado de pago
            let cumpleEstado = true;
            if (filtroEstado !== 'todos') {
                const estadoPagoDb = pedido.Estado_pago ? pedido.Estado_pago.toLowerCase().trim() : null;
                if (filtroEstado === 'espera') {
                    cumpleEstado = estadoPagoDb === null;
                } else {
                    cumpleEstado = estadoPagoDb === filtroEstado;
                }
            }
            
            return cumpleBusqueda && cumpleEstado;
        });
        
        renderizarPedidosFiltrados();
    }

    // Función para renderizar los pedidos filtrados
    function renderizarPedidosFiltrados() {
        if (!contenedorTarjetas) return;
        
        contenedorTarjetas.innerHTML = '';
        
        if (pedidosFiltrados.length === 0) {
            contenedorTarjetas.innerHTML = '<p style="text-align: center; color: var(--color-texto-claro);">No hay pedidos que coincidan con los filtros.</p>';
            return;
        }
        
        pedidosFiltrados.forEach(pedido => {
            // Calcular el total dinámicamente basándose en los productos
            let totalCalculado = 0;
            if (pedido.productos && Array.isArray(pedido.productos)) {
                pedido.productos.forEach(prod => {
                    totalCalculado += prod.cantidad * prod.precio_unitario;
                });
            }
            
            // Estado de pago
            let claseEstadoPago, textoEstadoPago;
            const estadoPagoDb = pedido.Estado_pago ? pedido.Estado_pago.toLowerCase().trim() : null;
            if (estadoPagoDb === null) {
                claseEstadoPago = 'espera';
                textoEstadoPago = 'En espera';
            } else if (estadoPagoDb === 'pendiente') {
                claseEstadoPago = 'pendiente';
                textoEstadoPago = 'Pendiente';
            } else if (estadoPagoDb === 'pagado') {
                claseEstadoPago = 'pagado';
                textoEstadoPago = 'Pagado';
            } else if (estadoPagoDb === 'cancelado') {
                claseEstadoPago = 'cancelado';
                textoEstadoPago = 'Cancelado';
            } else {
                claseEstadoPago = 'espera';
                textoEstadoPago = estadoPagoDb ? estadoPagoDb.charAt(0).toUpperCase() + estadoPagoDb.slice(1) : '';
            }
            
            // Estado de preparación
            let claseEstadoPreparacion = 'pedido';
            let textoEstadoPreparacion;
            const estadoPreparacion = pedido.estado_preparacion || '';
            if (estadoPreparacion === 'En preparación') {
                textoEstadoPreparacion = 'En Preparación';
            } else if (estadoPreparacion === 'Listo para en' || estadoPreparacion === 'Listo para entregar') {
                textoEstadoPreparacion = 'Listo para Servir';
            } else if (estadoPreparacion === 'Entregado') {
                textoEstadoPreparacion = 'Servido';
            } else if (estadoPreparacion === 'Cancelado') {
                textoEstadoPreparacion = 'Cancelado';
            } else {
                textoEstadoPreparacion = estadoPreparacion.charAt(0).toUpperCase() + estadoPreparacion.slice(1).replace(/_/g, ' ');
            }

            // Lógica de visibilidad de botones
            let botonesHTML = '';
            let estadoPreparacionHTML = '';
            if (claseEstadoPago === 'pendiente' || claseEstadoPago === 'espera') {
                botonesHTML += `<button class="btn-accion-pedido btn-detalle" data-id="${pedido.id_pedidos}"><i class="fas fa-eye"></i> Detalle</button>`;
                
                // Agregar botón "Listo para servir" si el estado de preparación es "En preparación"
                if (estadoPreparacion === 'En preparación') {
                    botonesHTML += `<button class="btn-accion-pedido btn-listo-servir" data-id="${pedido.id_pedidos}"><i class="fas fa-check"></i></button>`;
                } else {
                    // Mantener el espacio con un botón invisible
                    botonesHTML += `<button class="btn-accion-pedido btn-listo-servir btn-invisible" data-id="${pedido.id_pedidos}"><i class="fas fa-check"></i></button>`;
                }
                
                estadoPreparacionHTML = `<span><i class=\"fas fa-utensils\"></i> <span class=\"estado-pedido-tag ${claseEstadoPreparacion}\">${textoEstadoPreparacion}</span></span>`;
            } else if (claseEstadoPago === 'pagado') {
                botonesHTML += `<button class=\"btn-accion-pedido btn-recibo\" data-id=\"${pedido.id_pedidos}\"><i class=\"fas fa-receipt\"></i> Ver Recibo</button>`;
                
                // Agregar botón "Listo para servir" si el estado de preparación es "En preparación"
                if (estadoPreparacion === 'En preparación') {
                    botonesHTML += `<button class="btn-accion-pedido btn-listo-servir" data-id="${pedido.id_pedidos}"><i class="fas fa-check"></i></button>`;
                } else {
                    // Mantener el espacio con un botón invisible
                    botonesHTML += `<button class="btn-accion-pedido btn-listo-servir btn-invisible" data-id="${pedido.id_pedidos}"><i class="fas fa-check"></i></button>`;
                }
                
                estadoPreparacionHTML = `<span><i class=\"fas fa-utensils\"></i> <span class=\"estado-pedido-tag ${claseEstadoPreparacion}\">${textoEstadoPreparacion}</span></span>`;
            }

            // Serializar productos y otros datos para data-attributes
            const productosJSON = encodeURIComponent(JSON.stringify(pedido.productos || []));
            const dataAttrs = `
                data-id="${pedido.id_pedidos}"
                data-mesa="${pedido.numero_mesa}"
                data-total="${totalCalculado.toFixed(2)}"
                data-estado-pago="${claseEstadoPago}"
                data-estado-preparacion="${textoEstadoPreparacion}"
                data-productos="${productosJSON}"
                data-nombre-cajero="${pedido.nombre ? pedido.nombre : ''}"
                data-metodo-pago="${pedido.nombre_metodo_pago ? pedido.nombre_metodo_pago : ''}"
                data-monto-pagado="${pedido.monto_pagado ? pedido.monto_pagado : ''}"
                data-comentarios="${pedido.comentarios ? encodeURIComponent(pedido.comentarios) : ''}"
            `;

            // Renderizado de la tarjeta
            const tarjetaHTML = `
                <div class=\"tarjeta-pedido ${claseEstadoPago}\" ${dataAttrs}>
                    <div class=\"info-pedido\">
                        <span><i class=\"fas fa-hashtag\"></i> <b>#${String(pedido.id_pedidos).padStart(4, '0')}</b></span>
                        <span><i class=\"fas fa-chair\"></i> Mesa ${pedido.numero_mesa}</span>
                        <span><i></i> <b>$${totalCalculado.toFixed(2)}</b></span>
                        <span><i class=\"fas fa-info-circle\"></i> <span class=\"estado-pedido-tag ${claseEstadoPago}\">${textoEstadoPago}</span></span>
                        ${claseEstadoPago !== 'cancelado' ? estadoPreparacionHTML : ''}
                    </div>
                    ${claseEstadoPago !== 'cancelado' ? `<div class=\"acciones-pedido\">${botonesHTML}</div>` : ''}
                </div>
            `;
            contenedorTarjetas.insertAdjacentHTML('beforeend', tarjetaHTML.replace(/\"/g, '"'));
        });
        
        // Asignar listeners a los botones después de renderizar
        asignarListenersBotones();
    }

    // Función para asignar listeners a los botones
    function asignarListenersBotones() {
        // Listener para botones de detalle
        contenedorTarjetas.querySelectorAll('.btn-detalle').forEach(btn => {
        btn.addEventListener('click', function() {
                cargarMetodosPago();
                const tarjeta = btn.closest('.tarjeta-pedido');
                if (tarjeta) {
                    // Extraer datos del data-attribute
                    const productos = JSON.parse(decodeURIComponent(tarjeta.getAttribute('data-productos')));
                    const mesa = tarjeta.getAttribute('data-mesa');
                    const idPedido = tarjeta.getAttribute('data-id');
                    const comentarios = tarjeta.getAttribute('data-comentarios') ? decodeURIComponent(tarjeta.getAttribute('data-comentarios')) : '';
                    
                    // Guardar el ID del pedido en el modal para uso posterior
                    modalDetalle.setAttribute('data-pedido-id', idPedido);
                    
                    // Renderizar franja de datos principales simplificada
                    let datosPrincipales = `
                        <div class='modal-datos-principales'>
                            <span class='modal-titulo-pedido'>PEDIDO N°: ${String(idPedido).padStart(4, '0')} | Mesa: ${mesa}</span>
                        </div>
                    `;
                    // Renderizar tabla de productos
                    let tabla = `<table class='productos-tabla'><thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th><th>Subtotal</th></tr></thead><tbody>`;
                    let totalPedido = 0;
                    productos.forEach(prod => {
                        const subtotal = prod.cantidad * prod.precio_unitario;
                        totalPedido += subtotal;
                        tabla += `<tr><td>${prod.nombre_producto}</td><td>${prod.cantidad}</td><td>$${prod.precio_unitario.toFixed(2)}</td><td>$${subtotal.toFixed(2)}</td></tr>`;
                    });
                    tabla += `<tr class='total-row'><td colspan='3'>Total</td><td>$${totalPedido.toFixed(2)}</td></tr>`;
                    tabla += `</tbody></table>`;
                    
                    // Actualizar el atributo data-total de la tarjeta para que el cálculo del vuelto funcione correctamente
                    tarjeta.setAttribute('data-total', totalPedido.toFixed(2));
                    
                    // Renderizar bloque de comentarios
                    let comentariosHTML = `<div class='comentarios-block'><b>Comentarios:</b><br>${comentarios ? comentarios : '<span>Sin comentarios</span>'}</div>`;
                    document.getElementById('detalle-productos').innerHTML = datosPrincipales + tabla + comentariosHTML;
                    
                    // Configurar funcionalidad de pago después de abrir el modal
                    setTimeout(() => {
                        configurarMetodoPago();
                        configurarCampoMonto();
                        limpiarFormularioPago();
                    }, 100);
                }
                abrirModal(modalDetalle);
            });
        });

        // Listener para botones de recibo
        contenedorTarjetas.querySelectorAll('.btn-recibo').forEach(btn => {
            btn.addEventListener('click', function() {
                const tarjeta = btn.closest('.tarjeta-pedido');
                if (tarjeta) {
                    const productos = JSON.parse(decodeURIComponent(tarjeta.getAttribute('data-productos')));
                    const mesa = tarjeta.getAttribute('data-mesa');
                    const total = tarjeta.getAttribute('data-total');
                    const nombreCajero = tarjeta.getAttribute('data-nombre-cajero');
                    const metodoPago = tarjeta.getAttribute('data-metodo-pago');
                    const montoPagado = tarjeta.getAttribute('data-monto-pagado');
                    const idPedido = tarjeta.getAttribute('data-id');
                    // Renderizar recibo tipo ticket
                    let recibo = `<div class='recibo-titulo'>RESTAURANTE / BAR</div>`;
                    recibo += `<div class='recibo-linea'><span>Pedido</span><span>#${String(idPedido).padStart(4, '0')}</span></div>`;
                    recibo += `<div class='recibo-linea'><span>Mesa</span><span>${mesa}</span></div>`;
                    recibo += `<div class='recibo-linea'><span>Cajero</span><span>${nombreCajero ? nombreCajero : '-'}</span></div>`;
                    recibo += `<div class='recibo-linea'><span>Fecha</span><span>${new Date().toLocaleString()}</span></div>`;
                    recibo += `<hr class='recibo-separador'>`;
                    productos.forEach(prod => {
                        const subtotal = prod.cantidad * prod.precio_unitario;
                        recibo += `<div class='recibo-linea'><span>${prod.cantidad} x ${prod.nombre_producto}</span><span>$${subtotal.toFixed(2)}</span></div>`;
                    });
                    recibo += `<div class='recibo-total'><span>Total</span><span>$${parseFloat(total).toFixed(2)}</span></div>`;
                    recibo += `<div class='recibo-linea'><span>Método</span><span>${metodoPago ? metodoPago : '-'}</span></div>`;
                    recibo += `<div class='recibo-linea'><span>Pagado</span><span>$${montoPagado ? parseFloat(montoPagado).toFixed(2) : '-'}</span></div>`;
                    document.getElementById('recibo-contenido').innerHTML = recibo;
                }
                abrirModal(modalRecibo);
            });
        });

        // Listener para botones "Listo para entregar"
        contenedorTarjetas.querySelectorAll('.btn-listo-servir').forEach(btn => {
            btn.addEventListener('click', async function() {
                // Verificar si el botón está invisible
                if (btn.classList.contains('btn-invisible')) {
                    return; // No hacer nada si el botón está oculto
                }
                
                const tarjeta = btn.closest('.tarjeta-pedido');
                if (tarjeta) {
                    const idPedido = tarjeta.getAttribute('data-id');
                    console.log('Intentando actualizar pedido ID:', idPedido, 'a estado: Listo para entregar');
                    const confirmacion = confirm('¿Confirmar que el pedido está listo para entregar?');
                    
                    if (confirmacion) {
                        try {
                            const response = await fetch('../publico/index.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json'
                                },
                                body: JSON.stringify({
                                    action: 'actualizar_estado_pedido',
                                    id_pedidos: idPedido,
                                    nuevo_estado: 'Listo para entregar'
                                })
                            });

                            if (!response.ok) {
                                throw new Error(`HTTP error! status: ${response.status}`);
                            }

                            const resultado = await response.json();
                            console.log('Respuesta del servidor:', resultado);
                            
                            if (resultado.success) {
                                alert('Estado del pedido actualizado correctamente.');
                                cargarPedidos(); // Recargar las tarjetas para mostrar el nuevo estado
                            } else {
                                alert('Error al actualizar el estado del pedido: ' + resultado.message);
                            }
                        } catch (error) {
                            console.error('Error al actualizar estado del pedido:', error);
                            alert('Error de conexión al intentar actualizar el estado del pedido.');
                        }
                    }
                }
            });
        });
    }

    // Configurar listeners para los filtros
    function configurarFiltros() {
        const inputBuscar = document.getElementById('buscar');
        const selectEstado = document.getElementById('filtro-estado');
        
        if (inputBuscar) {
            inputBuscar.addEventListener('input', aplicarFiltros);
        }
        
        if (selectEstado) {
            selectEstado.addEventListener('change', aplicarFiltros);
        }
    }

    // Función para actualizar las tarjetas de pedidos
    async function cargarPedidos() {
        if (!contenedorTarjetas) {
            return;
        }
        contenedorTarjetas.innerHTML = '<p style="text-align: center; color: var(--color-texto-claro);">Cargando pedidos...</p>';
        try {
            const response = await fetch('../publico/index.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ action: 'obtener_pedidos_json' })
            });
            const pedidos = await response.json();
            contenedorTarjetas.innerHTML = '';
            if (Array.isArray(pedidos) && pedidos.length > 0) {
                todosLosPedidos = pedidos;
                pedidosFiltrados = pedidos;
                renderizarPedidosFiltrados();
            } else {
                contenedorTarjetas.innerHTML = '<p style="text-align: center; color: var(--color-texto-claro);">No hay pedidos para mostrar.</p>';
            }
        } catch (error) {
            contenedorTarjetas.innerHTML = '<p style="text-align: center; color: red;">Error al cargar los pedidos.</p>';
        }
    }

    // Función para cargar métodos de pago dinámicamente
    async function cargarMetodosPago() {
        const select = document.getElementById('metodo-pago-modal');
        if (!select) return;
        select.innerHTML = '<option value="">Seleccionar</option>';
        try {
            const response = await fetch('../publico/index.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'obtener_metodos_pago' })
            });
            const metodos = await response.json();
            if (Array.isArray(metodos)) {
                metodos.forEach(metodo => {
                    const opt = document.createElement('option');
                    opt.value = metodo.descripcion;
                    opt.textContent = metodo.descripcion;
                    select.appendChild(opt);
                });
            }
        } catch (e) {
            // Si hay error, dejar solo la opción por defecto
        }
    }

    // Función para manejar el cambio de método de pago
    function configurarMetodoPago() {
        const selectMetodo = document.getElementById('metodo-pago-modal');
        const inputMonto = document.getElementById('monto-recibido');
        const btnRegistrar = document.getElementById('btn-registrar-pago');
        
        if (!selectMetodo || !inputMonto || !btnRegistrar) return;
        
        selectMetodo.addEventListener('change', function() {
            const metodoSeleccionado = this.value;
            const esEfectivo = metodoSeleccionado.toLowerCase().includes('efectivo');
            
            // Habilitar/deshabilitar campo de monto según método
            inputMonto.disabled = !esEfectivo;
            
            if (!esEfectivo) {
                // Si no es efectivo, establecer el monto igual al total
                const modalDetalle = document.getElementById('modal-detalle');
                const tarjeta = modalDetalle.querySelector('.tarjeta-pedido-activa') || 
                               document.querySelector('.tarjeta-pedido[data-id="' + modalDetalle.getAttribute('data-pedido-id') + '"]');
                
                if (tarjeta) {
                    const total = parseFloat(tarjeta.getAttribute('data-total'));
                    inputMonto.value = total.toFixed(2);
                    calcularVuelto();
                }
            } else {
                // Si es efectivo, limpiar el campo para que el usuario ingrese el monto
                inputMonto.value = '';
                ocultarVuelto();
            }
            
            validarFormularioPago();
        });
    }

    // Función para calcular el vuelto
    function calcularVuelto() {
        const inputMonto = document.getElementById('monto-recibido');
        const campoVuelto = document.getElementById('campo-vuelto');
        const vueltoCalculo = document.getElementById('vuelto-calculo');
        
        if (!inputMonto || !campoVuelto || !vueltoCalculo) return;
        
        const modalDetalle = document.getElementById('modal-detalle');
        const tarjeta = modalDetalle.querySelector('.tarjeta-pedido-activa') || 
                       document.querySelector('.tarjeta-pedido[data-id="' + modalDetalle.getAttribute('data-pedido-id') + '"]');
        
        if (!tarjeta) return;
        
        const total = parseFloat(tarjeta.getAttribute('data-total'));
        const montoRecibido = parseFloat(inputMonto.value) || 0;
        const vuelto = montoRecibido - total;
        
        if (montoRecibido > total && vuelto > 0) {
            // Mostrar vuelto
            vueltoCalculo.textContent = `$${vuelto.toFixed(2)}`;
            vueltoCalculo.className = 'vuelto-valor';
            campoVuelto.style.display = 'block';
        } else if (montoRecibido < total && montoRecibido > 0) {
            // Mostrar faltante
            vueltoCalculo.textContent = `Faltan $${Math.abs(vuelto).toFixed(2)}`;
            vueltoCalculo.className = 'vuelto-valor negativo';
            campoVuelto.style.display = 'block';
        } else {
            // Ocultar campo de vuelto
            ocultarVuelto();
        }
    }

    // Función para ocultar el campo de vuelto
    function ocultarVuelto() {
        const campoVuelto = document.getElementById('campo-vuelto');
        if (campoVuelto) {
            campoVuelto.style.display = 'none';
        }
    }

    // Función para validar el formulario de pago
    function validarFormularioPago() {
        const selectMetodo = document.getElementById('metodo-pago-modal');
        const inputMonto = document.getElementById('monto-recibido');
        const btnRegistrar = document.getElementById('btn-registrar-pago');
        
        if (!selectMetodo || !inputMonto || !btnRegistrar) return;
        
        const metodoSeleccionado = selectMetodo.value;
        const montoRecibido = parseFloat(inputMonto.value) || 0;
        
        // Obtener el total del pedido
        const modalDetalle = document.getElementById('modal-detalle');
        const tarjeta = modalDetalle.querySelector('.tarjeta-pedido-activa') || 
                       document.querySelector('.tarjeta-pedido[data-id="' + modalDetalle.getAttribute('data-pedido-id') + '"]');
        
        if (!tarjeta) return;
        
        const total = parseFloat(tarjeta.getAttribute('data-total'));
        const esEfectivo = metodoSeleccionado.toLowerCase().includes('efectivo');
        
        // Validar que se haya seleccionado método de pago
        if (!metodoSeleccionado) {
            btnRegistrar.disabled = true;
            return;
        }
        
        // Para efectivo, validar que el monto sea suficiente
        if (esEfectivo && montoRecibido < total) {
            btnRegistrar.disabled = true;
            return;
        }
        
        // Para otros métodos, el monto debe ser igual al total
        if (!esEfectivo && montoRecibido !== total) {
            btnRegistrar.disabled = true;
            return;
        }
        
        btnRegistrar.disabled = false;
    }

    // Función para configurar el campo de monto
    function configurarCampoMonto() {
        const inputMonto = document.getElementById('monto-recibido');
        if (!inputMonto) return;
        
        // Remover listeners anteriores para evitar duplicados
        inputMonto.removeEventListener('input', calcularVuelto);
        inputMonto.removeEventListener('input', validarFormularioPago);
        
        // Agregar nuevos listeners
        inputMonto.addEventListener('input', calcularVuelto);
        inputMonto.addEventListener('input', validarFormularioPago);
    }

    // Función para limpiar el formulario de pago
    function limpiarFormularioPago() {
        const selectMetodo = document.getElementById('metodo-pago-modal');
        const inputMonto = document.getElementById('monto-recibido');
        const btnRegistrar = document.getElementById('btn-registrar-pago');
        
        if (selectMetodo) selectMetodo.value = '';
        if (inputMonto) {
            inputMonto.value = '';
            inputMonto.disabled = true;
        }
        if (btnRegistrar) btnRegistrar.disabled = true;
        
        ocultarVuelto();
    }

    // Listeners para cerrar los modales
    if (cerrarDetalleX) cerrarDetalleX.onclick = () => cerrarModal(modalDetalle);
    if (btnCerrarModalDetalle) btnCerrarModalDetalle.onclick = () => cerrarModal(modalDetalle);
    if (cerrarReciboX) cerrarReciboX.onclick = () => cerrarModal(modalRecibo);
    if (btnCerrarModalRecibo) btnCerrarModalRecibo.onclick = () => cerrarModal(modalRecibo);

    // Listener para el botón cancelar pedido
    const btnCancelarPedido = document.getElementById('btn-cancelar-pedido');
    if (btnCancelarPedido) {
        btnCancelarPedido.addEventListener('click', async function() {
            const confirmacion = confirm('¿Desea cancelar el pedido?');
            if (confirmacion) {
                // Obtener el ID del pedido desde el modal
                const modalDetalle = document.getElementById('modal-detalle');
                const idPedido = modalDetalle.getAttribute('data-pedido-id');
                if (!idPedido) {
                    alert('Error: No se pudo obtener el ID del pedido.');
                    return;
                }

                try {
                    const response = await fetch('../publico/index.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            action: 'cancelar_pago',
                            id_pedidos: idPedido
                        })
                    });

                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }

                    const resultado = await response.json();
                    
                    if (resultado.success) {
                        alert('Pedido cancelado exitosamente.');
                        cerrarModal(modalDetalle);
                        cargarPedidos(); // Recargar las tarjetas para mostrar el nuevo estado
                    } else {
                        alert('Error al cancelar el pedido: ' + resultado.message);
                    }
                } catch (error) {
                 
                    alert('Error de conexión al intentar cancelar el pedido.');
                }
            }
        });
    }

    // Listener para el botón registrar pago
    const btnRegistrarPago = document.getElementById('btn-registrar-pago');
    if (btnRegistrarPago) {
        btnRegistrarPago.addEventListener('click', async function() {
         
            
            const modalDetalle = document.getElementById('modal-detalle');
            const selectMetodo = document.getElementById('metodo-pago-modal');
            const inputMonto = document.getElementById('monto-recibido');
            
            if (!modalDetalle || !selectMetodo || !inputMonto) {
                alert('Error: No se pudieron obtener los datos del formulario.');
                return;
            }
            
            const idPedido = modalDetalle.getAttribute('data-pedido-id');
            const metodoPago = selectMetodo.value;
            const montoPagado = parseFloat(inputMonto.value);
            
            
            if (!idPedido || !metodoPago || !montoPagado) {
                alert('Error: Por favor complete todos los campos.');
                return;
            }
            
            try {
             
                const url = '../publico/index.php';
                
                
                const requestData = {
                    action: 'registrar_pago',
                    id_pedidos: idPedido,
                    metodo_pago: metodoPago,
                    monto_pagado: montoPagado
                };
                
                
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(requestData)
                });

             
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const responseText = await response.text();
                
                
                let resultado;
                try {
                    resultado = JSON.parse(responseText);
                } catch (parseError) {
                    
                    throw new Error('Respuesta del servidor no es JSON válido');
                }
            
                
                if (resultado.success) {
                    alert('Pago registrado exitosamente.');
                    cerrarModal(modalDetalle);
                    cargarPedidos(); // Recargar las tarjetas para mostrar el nuevo estado
                } else {
                    alert('Error al registrar el pago: ' + resultado.message);
                }
            } catch (error) {
                
                alert('Error de conexión al intentar registrar el pago.');
            }
        });
    }

    cargarPedidos();
    configurarFiltros();
    // setInterval(cargarPedidos, 30000); // Si quieres recarga periódica, descomenta esta línea
});