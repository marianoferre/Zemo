document.addEventListener('DOMContentLoaded', function() {
    // 1. Obtener todos los elementos de filtrado
    const todasLasMesas = Array.from(document.querySelectorAll('.mesa-individual'));
    const botonFiltroCuenta = document.getElementById('filtro-cuenta-abierta');
    const botonFiltroLlamada = document.getElementById('filtro-llamada-activa');
    const inputFiltroNumero = document.getElementById('filtro-numero-mesa');
    const selectFiltroEstado = document.getElementById('filtro-estado-ocupacion');

    // 2. Variables para controlar los filtros
    let filtroCuentaActivo = false;
    let filtroLlamadaActivo = false;

    // 3. Función para aplicar todos los filtros
    function aplicarFiltros() {
        // Obtener valores de los filtros
        const numeroMesa = inputFiltroNumero.value.trim().toLowerCase();
        const estadoOcupacion = selectFiltroEstado.value;

    
        // Aplicar filtros a cada mesa
        todasLasMesas.forEach(function(mesa) {
            let mostrarMesa = true; // Controla la visibilidad de la mesa completa

            // Obtener el elemento de atención requerida y el estado de llamada
            const atencionRequeridaElement = mesa.querySelector('.atencion-requerida');
            const idMesa = mesa.getAttribute('data-id-mesa'); // Obtén el ID de la mesa
            const tieneLlamada = mesa.getAttribute('data-llamada-activa') === 'true'; // Lee el atributo actualizado por obtenerYActualizarLlamadas()



            // *** Lógica para los filtros de la MESA COMPLETA ***
            // Filtro por número de mesa
            if (numeroMesa) {
                const numeroMesaActual = mesa.getAttribute('data-numero-mesa').toLowerCase();
                mostrarMesa = numeroMesaActual.includes(numeroMesa);
            }
            // Otros filtros (se aplican si no hay filtro por número)
            else {
                // Filtro de cuenta abierta
                if (filtroCuentaActivo) {
                    const cuentaAbierta = mesa.getAttribute('data-estado-cuenta') === 'pendiente';
                    mostrarMesa = mostrarMesa && cuentaAbierta;
                }

                // Filtro de llamada activa: Si el filtro de llamada está ACTIVO,
                // solo se mostrarán las mesas que tienen una llamada.
                if (filtroLlamadaActivo) {
                    mostrarMesa = mostrarMesa && tieneLlamada;
                }

                // Filtro de estado de ocupación
                if (estadoOcupacion !== 'todas') {
                    const estadoMesa = mesa.getAttribute('data-estado-mesa');
                    mostrarMesa = mostrarMesa && (estadoMesa === estadoOcupacion);
                }
            }

            // Mostrar u ocultar la MESA COMPLETA
           
            mesa.style.display = mostrarMesa ? '' : 'none'; // Usa '' para revertir a CSS por defecto (block, flex, etc.)
        

            // *** Lógica para mostrar/ocultar SOLO el mensaje de ATENCIÓN REQUERIDA ***
            // Esto es crucial para que el mensaje aparezca correctamente DENTRO de la mesa.
            // Se muestra si la mesa tiene llamada ACTIVA, independientemente de los filtros de visibilidad de la mesa.
            // Si la mesa está oculta por un filtro, esta parte no importará porque la mesa entera no se verá.
            if (atencionRequeridaElement) {
                if (tieneLlamada) {
                    atencionRequeridaElement.style.display = 'block';
                  
                } else {
                    atencionRequeridaElement.style.display = 'none';
                  
                }
            }
        });

        console.log('--- Fin Aplicando filtros ---');
    }
    // 4. Evento para el botón de filtro de cuenta
    if (botonFiltroCuenta) {
        botonFiltroCuenta.addEventListener('click', function() {
            // Limpiar búsqueda por número
            if (inputFiltroNumero.value.trim()) {
                inputFiltroNumero.value = '';
            }

            // Cambiar estado del filtro
            filtroCuentaActivo = !filtroCuentaActivo;
            this.classList.toggle('activo', filtroCuentaActivo);

            // Desactivar filtro de llamada si se activa este
            if (filtroCuentaActivo) {
                filtroLlamadaActivo = false;
                if (botonFiltroLlamada) {
                    botonFiltroLlamada.classList.remove('activo');
                }
            }

            aplicarFiltros();
        });
    }

    // 5. Evento para el botón de filtro de llamada
    if (botonFiltroLlamada) {
        botonFiltroLlamada.addEventListener('click', function() {
            // Limpiar búsqueda por número
            if (inputFiltroNumero.value.trim()) {
                inputFiltroNumero.value = '';
            }

            // Cambiar estado del filtro
            filtroLlamadaActivo = !filtroLlamadaActivo;
            this.classList.toggle('activo', filtroLlamadaActivo);

            // Desactivar filtro de cuenta si se activa este
            if (filtroLlamadaActivo) {
                filtroCuentaActivo = false;
                if (botonFiltroCuenta) {
                    botonFiltroCuenta.classList.remove('activo');
                }
            }

            aplicarFiltros();
        });
    }

    // 6. Evento para el input de búsqueda por número
    if (inputFiltroNumero) {
        inputFiltroNumero.addEventListener('input', function() {
            // Si hay texto, desactivar otros filtros
            if (this.value.trim()) {
                filtroCuentaActivo = false;
                filtroLlamadaActivo = false;
                if (botonFiltroCuenta) botonFiltroCuenta.classList.remove('activo');
                if (botonFiltroLlamada) botonFiltroLlamada.classList.remove('activo');
            }
            aplicarFiltros();
        });
    }

    // 7. Evento para el select de estado de ocupación
    if (selectFiltroEstado) {
        selectFiltroEstado.addEventListener('change', aplicarFiltros);
    }

    // 8. Aplicar filtros iniciales
    aplicarFiltros();

    // ==========================================================
    // NUEVA LÓGICA PARA LLAMADAS EN TIEMPO REAL
    // ==========================================================

    /**
     * Consulta el servidor para obtener las llamadas activas y actualiza la UI.
     */
    async function obtenerYActualizarLlamadas() {
        
        try {
            const response = await fetch('../publico/index.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ action: 'obtener_llamadas_activas' }) // Nueva acción en index.php
            });
            // Esperamos un objeto como: { "1": {"tipo_llamada": "necesito ayuda"}, "3": {"tipo_llamada": "quiero pedir la cuenta"} }
            const data = await response.json(); 

            if (data && typeof data === 'object') {
                todasLasMesas.forEach(mesaElement => {
                    const idMesa = mesaElement.getAttribute('data-id-mesa');
                    const atencionRequeridaElement = mesaElement.querySelector('.atencion-requerida');
                    const tipoLlamadaTextoElement = mesaElement.querySelector('.atencion-requerida .tipo-llamada-texto');

                    const currentLlamadaActiva = mesaElement.getAttribute('data-llamada-activa');

                    if (atencionRequeridaElement && tipoLlamadaTextoElement) {
                        if (data[idMesa]) { // Si esta mesa tiene una llamada activa en los datos recibidos
                            // Solo actualizar si el estado cambió
                            if (currentLlamadaActiva !== 'true') {
                                mesaElement.setAttribute('data-llamada-activa', 'true');
                                mesaElement.setAttribute('data-tipo-llamada-cliente', data[idMesa].tipo_llamada);
                                atencionRequeridaElement.style.display = 'block'; // Hacer visible
                                // Capitaliza la primera letra del tipo de llamada para mostrar
                                tipoLlamadaTextoElement.textContent = data[idMesa].tipo_llamada.charAt(0).toUpperCase() + data[idMesa].tipo_llamada.slice(1);
                                console.log(`Mesa ${idMesa}: Llamada activa detectada. Tipo: ${data[idMesa].tipo_llamada}.`);
                            }
                        } else { // Si esta mesa NO tiene una llamada activa en los datos recibidos
                            // Solo actualizar si el estado cambió
                            if (currentLlamadaActiva === 'true') {
                                mesaElement.setAttribute('data-llamada-activa', 'false');
                                mesaElement.setAttribute('data-tipo-llamada-cliente', ''); // Limpiar el atributo
                                atencionRequeridaElement.style.display = 'none'; // Ocultar
                                tipoLlamadaTextoElement.textContent = ''; // Limpiar el texto
                                console.log(`Mesa ${idMesa}: Llamada activa finalizada.`);
                            }
                        }
                    }
                });
                aplicarFiltros(); // Reaplicar filtros después de actualizar las mesas para que el filtro "Solo llamadas activas" funcione.
            } else {
                console.error('Formato de datos de llamadas inesperado:', data);
            }
        } catch (error) {
            console.error('Error al obtener llamadas activas:', error);
            // Puedes mostrar un mensaje al usuario o simplemente registrar el error
        }
    }

    // Ejecutar la función al cargar la página para reflejar el estado inicial de las llamadas
    obtenerYActualizarLlamadas();

    // Actualizar las llamadas cada X segundos (por ejemplo, cada 5 segundos)
    const INTERVALO_ACTUALIZACION_LLAMADAS = 5000; // 5 segundos
    setInterval(obtenerYActualizarLlamadas, INTERVALO_ACTUALIZACION_LLAMADAS)


    // Variable global (o accesible) para almacenar la mesa actualmente seleccionada
    let mesaActivaParaAsignacion = null;


    // Función para inicializar la funcionalidad de asignación de meseros en todas las mesas
    function inicializarAsignacionMeseros() {
        document.querySelectorAll('.mesa-individual').forEach(mesa => {
            // Cierra cualquier menú abierto al inicio (si no queremos que se mantengan abiertos)
            const menuMeseros = mesa.querySelector('.menu-meseros');
            if (menuMeseros) {
                menuMeseros.classList.remove('activo'); // Asegura que los menús estén ocultos al cargar
            }

            // Actualiza el estado visual del botón "Asignar mesero" al cargar la página
            // para cada mesa individual, basándose en los meseros ya cargados por PHP.
            actualizarEstadoVisualizacion(mesa);

            // También, actualiza los meseros disponibles en el menú de cada mesa
            // (oculta los que ya están asignados a ESA mesa).
            if (menuMeseros) {
                actualizarMeserosDisponibles(menuMeseros, mesa.querySelector('.meseros-asignados'));
            }
        });
    }

    // Llama a esta función para inicializar todo
    inicializarAsignacionMeseros();

    todasLasMesas.forEach(mesa => {
        actualizarEstadoBotonCerrarMesa(mesa); 
    });


    // --- MANEJO DE EVENTOS ---

    // 1. Manejar clic en el botón "Asignar Mesero"
    document.addEventListener('click', function(e) {
        const btnAsignar = e.target.closest('.btn-asignar-mesero');
        if (btnAsignar) {
            const mesaIndividual = btnAsignar.closest('.mesa-individual');
            const menuMeseros = mesaIndividual.querySelector('.menu-meseros');


            // Cierra todos los otros menús de meseros que puedan estar abiertos
            document.querySelectorAll('.menu-meseros').forEach(menu => {
                if (menu !== menuMeseros) {
                    menu.classList.remove('activo');
                }
            });

            // Toggle la visibilidad del menú
            if (menuMeseros.classList.contains('activo')) {
                menuMeseros.classList.remove('activo');
                mesaActivaParaAsignacion = null; // Reinicia la mesa activa
            } else {
                menuMeseros.classList.add('activo');
                mesaActivaParaAsignacion = mesaIndividual; // Establece la mesa activa
                
                // Actualiza los meseros disponibles en este menú específico
                actualizarMeserosDisponibles(menuMeseros, mesaIndividual.querySelector('.meseros-asignados'));
            }
            
            e.stopPropagation(); // Evita que el clic se propague al documento y cierre el menú inmediatamente
        }
    });

    // 2. Manejar clic fuera del menú de meseros para cerrarlo
    document.addEventListener('click', function(e) {
        const clickedInsideMenu = e.target.closest('.menu-meseros');
        const clickedOnBtnAsignar = e.target.closest('.btn-asignar-mesero');
        
        if (!clickedInsideMenu && !clickedOnBtnAsignar) {
            document.querySelectorAll('.menu-meseros').forEach(menu => {
                menu.classList.remove('activo');
            });
            mesaActivaParaAsignacion = null; // Reinicia la mesa activa
        }
    });

    // 3. Manejar clic en un mesero de la lista de asignación
    document.addEventListener('click', async function(e) {
        const meseroLi = e.target.closest('.menu-meseros ul li');
        if (meseroLi && mesaActivaParaAsignacion) {
            const idMesa = mesaActivaParaAsignacion.getAttribute('data-id-mesa');
            const idMesero = meseroLi.getAttribute('data-id-usuario');
            const nombreMesero = meseroLi.getAttribute('data-mesero');
            const meserosAsignadosContainer = mesaActivaParaAsignacion.querySelector('.meseros-asignados');
            const menuMeseros = mesaActivaParaAsignacion.querySelector('.menu-meseros');
                
            // Llama a la función para asignar el mesero
            const exito = await asignarRemoverMesero(idMesa, idMesero, 'asignar_mesero', meserosAsignadosContainer, nombreMesero, mesaActivaParaAsignacion);
            
            if (exito) {
                // Cerrar el menú después de la asignación
                menuMeseros.classList.remove('activo');
                mesaActivaParaAsignacion = null; // Reinicia la mesa activa
            }
        }
    });

    // 4. Manejar clic en el botón "Remover Mesero" y "Cerrar Mesa" (combinado)
    document.addEventListener('click', async function(e) {
        // Lógica para remover mesero
        const btnRemover = e.target.closest('.btn-remover-mesero');
        if (btnRemover) {
            const idMesero = btnRemover.getAttribute('data-id-mesero');
            const meseroItem = btnRemover.closest('.mesero-item');
            const mesaIndividual = btnRemover.closest('.mesa-individual');
            const idMesa = mesaIndividual.getAttribute('data-id-mesa');
            const meserosAsignadosContainer = mesaIndividual.querySelector('.meseros-asignados');
 
            // Llama a la función para remover el mesero
            await asignarRemoverMesero(idMesa, idMesero, 'remover_asignacion', meserosAsignadosContainer, null, mesaIndividual);
        }

        // Lógica para manejar clic en el botón "Cerrar Mesa"
        const btnCerrarMesa = e.target.closest('.btn-cerrar-mesa'); 
        if (btnCerrarMesa) {
            const mesaIndividual = btnCerrarMesa.closest('.mesa-individual');
            const idMesa = mesaIndividual.getAttribute('data-id-mesa'); // Obtener el ID de la mesa

            // Verificar el estado de los pedidos de la mesa
            const estadoPedidos = await verificarEstadoMesa(idMesa);

            if (estadoPedidos) { // Si la verificación fue exitosa (no hubo errores de red/servidor)
                if (estadoPedidos.todos_pagados && estadoPedidos.todos_entregados) {
                    // Si las condiciones se cumplen, pedir confirmación al usuario
                    const confirmarCierre = confirm('Todos los pedidos de esta mesa están pagados y entregados. ¿Deseas liberar la mesa?');

                    if (confirmarCierre) {
                        // Si el usuario confirma, proceder a liberar la mesa
                        const exitoLiberacion = await liberarMesa(idMesa);

                        if (exitoLiberacion) {
                            // Actualizar la interfaz de usuario (DOM)
                            mesaIndividual.setAttribute('data-estado-mesa', 'libre'); // Cambia el atributo de estado
                            
                            // Ocultar elementos de estado de cuenta/pago (si la mesa está libre, no hay cuenta activa)
                            const detallesMesa = mesaIndividual.querySelector('.detalles-mesa');
                            if (detallesMesa) {
                                const estadoPago = detallesMesa.querySelector('.estado-pago');
                                if (estadoPago) estadoPago.style.display = 'none'; // Oculta el estado de pago
                            }
                            
                            // Deshabilitar el botón de "Cerrar Mesa"
                            btnCerrarMesa.disabled = true; 
                            
                            // Re-aplicar filtros para que la mesa se oculte/muestre según el filtro de estado
                            aplicarFiltros(); 
                        }
                    }
                } else {
                    // Si no todos los pedidos están pagados/entregados, alertar al usuario
                    let mensaje = 'No se puede cerrar la mesa. ';
                    if (!estadoPedidos.todos_entregados) {
                        mensaje += 'Hay pedidos pendientes de entrega. ';
                    }
                    if (!estadoPedidos.todos_pagados) {
                        mensaje += 'Hay pedidos pendientes de pago.';
                    }
                    alert(mensaje);
                }
            }
            // Si estadoPedidos es null, la función verificarEstadoMesa ya mostró un alert de error
        }
    }); // Cierre del único document.addEventListener('click', ...)

    // --- FUNCIONES DE APOYO ---

    // ACTUALIZAR EL ESTADO VISUAL DEL BOTÓN "CERRAR MESA"
    async function actualizarEstadoBotonCerrarMesa(mesaIndividual) { 
        const btnCerrarMesa = mesaIndividual.querySelector('.btn-cerrar-mesa');
        if (btnCerrarMesa) {
            const idMesa = mesaIndividual.getAttribute('data-id-mesa');
            const estadoMesa = mesaIndividual.getAttribute('data-estado-mesa');

            // Si la mesa no está ocupada, deshabilitar inmediatamente el botón
            if (estadoMesa !== 'ocupada') {
                btnCerrarMesa.disabled = true;
                btnCerrarMesa.title = 'Mesa no ocupada';
                return;
            }

            // Si la mesa está ocupada, verificar el estado de sus pedidos
            const estadoPedidos = await verificarEstadoMesa(idMesa);

            if (estadoPedidos) {
                if (estadoPedidos.todos_pagados && estadoPedidos.todos_entregados) {
                    btnCerrarMesa.disabled = false;
                    btnCerrarMesa.title = 'Cerrar mesa';
                } else {
                    btnCerrarMesa.disabled = true;
                    let titleText = 'Pendientes: ';
                    if (!estadoPedidos.todos_entregados) {
                        titleText += 'entrega ';
                    }
                    if (!estadoPedidos.todos_pagados) {
                        titleText += 'pago ';
                    }
                    btnCerrarMesa.title = titleText.trim();
                }
            } else {
                btnCerrarMesa.disabled = true;
                btnCerrarMesa.title = 'Error al verificar estado';
            }
        }
    }

    // VERIFICAR ESTADO DE MESA ANTES DE CERRAR
    async function verificarEstadoMesa(idMesa) {
        console.log(`Iniciando verificación de estado para Mesa ID: ${idMesa}...`); // <-- NUEVO
        try {
            const response = await fetch('../publico/index.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'verificar_estado_mesa', 
                    id_mesa: idMesa
                })
            });

            const data = await response.json(); 

            if (data.success) {
                console.log(`Verificación de estado de Mesa ${idMesa} exitosa. Datos recibidos:`, data.data); // <-- MODIFICADO
                return data.data; 
            } else {
                console.error('Error al verificar estado de la mesa:', data.message);
                alert('Error al verificar estado de la mesa: ' + data.message);
                return null; 
            }
        } catch (error) {
            console.error('Error en la petición AJAX para verificar estado de mesa:', error);
            alert('Hubo un problema de conexión al servidor al verificar el estado de la mesa.');
            return null; 
        }
    }

    // LIBERAR MESA
    async function liberarMesa(idMesa) {
        console.log(`Intentando liberar Mesa ID: ${idMesa}...`); // <-- NUEVO
        try {
            const response = await fetch('../publico/index.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'liberar_mesa', 
                    id_mesa: idMesa
                })
            });

            const data = await response.json(); 

            if (data.success) {
                console.log(`Mesa ${idMesa} liberada exitosamente:`, data.message); // <-- MODIFICADO
                alert(data.message); 
                return true; 
            } else {
                console.error('Error al liberar la mesa:', data.message);
                alert('Error al liberar la mesa: ' + data.message);
                return false; 
            }
        } catch (error) {
            console.error('Error en la petición AJAX para liberar mesa:', error);
            alert('Hubo un problema de conexión al servidor al intentar liberar la mesa.');
            return false; 
        }
    }

    // Modificación a actualizarMeserosDisponibles para usar el contenedor de asignados
    function actualizarMeserosDisponibles(menuMeseros, meserosAsignadosContainer) {
        const meserosAsignadosIds = Array.from(meserosAsignadosContainer.querySelectorAll('.mesero-item'))
            .map(item => item.getAttribute('data-id-mesero'));

        const listaMeserosUl = menuMeseros.querySelector('ul');
        let meserosVisiblesCount = 0;

        if (listaMeserosUl) { // Si existe la lista de meseros (PHP la generó)
            Array.from(listaMeserosUl.children).forEach(li => {
                const idMeseroLi = li.getAttribute('data-id-usuario');
                if (meserosAsignadosIds.includes(idMeseroLi)) {
                    li.style.display = 'none'; // Oculta si ya está asignado
                } else {
                    li.style.display = 'block'; // Asegura que sea visible si no está asignado
                    meserosVisiblesCount++;
                }
            });

            // Gestionar el mensaje "No hay meseros disponibles"
            let mensajeNoMeserosP = menuMeseros.querySelector('.no-meseros-mensaje-js');
            if (meserosVisiblesCount === 0) {
                // No añadir la clase 'activo' aquí, ya que podría cerrar el menú si se hace esto.
                // menuMeseros.classList.add('activo'); // Esto está incorrecto aquí, se remueve.
                if (!mensajeNoMeserosP) {
                    mensajeNoMeserosP = document.createElement('p');
                    mensajeNoMeserosP.className = 'no-meseros-mensaje no-meseros-mensaje-js'; 
                    mensajeNoMeserosP.style.cssText = 'padding: 10px; text-align: center; color: #888;';
                    menuMeseros.appendChild(mensajeNoMeserosP);
                }
                mensajeNoMeserosP.textContent = 'No hay meseros disponibles.';
                mensajeNoMeserosP.style.display = 'block';
            } else {
                listaMeserosUl.style.display = 'block';
                if (mensajeNoMeserosP) {
                    mensajeNoMeserosP.style.display = 'none';
                }
            }
        } else { // Si PHP no generó la lista (no hay meseros conectados)
            let mensajeNoMeserosP = menuMeseros.querySelector('.no-meseros-mensaje'); 
            if (!mensajeNoMeserosP) { 
                    mensajeNoMeserosP = document.createElement('p');
                    mensajeNoMeserosP.className = 'no-meseros-mensaje no-meseros-mensaje-js';
                    mensajeNoMeserosP.style.cssText = 'padding: 10px; text-align: center; color: #888;';
                    menuMeseros.appendChild(mensajeNoMeserosP);
            }
            mensajeNoMeserosP.textContent = 'No hay meseros disponibles.'; 
            mensajeNoMeserosP.style.display = 'block';
        }
    }


    // Nueva función para gestionar el botón "Asignar mesero"
    // Se llamará después de cada asignación/remoción exitosa
    function actualizarEstadoVisualizacion(mesaIndividual) {
        const meserosAsignadosCount = mesaIndividual.querySelectorAll('.mesero-item').length;
        const btnAsignar = mesaIndividual.querySelector('.btn-asignar-mesero');
        const limiteMeseros = 2; // Definir el límite de meseros por mesa

        if (meserosAsignadosCount >= limiteMeseros) {
            if (btnAsignar) {
                btnAsignar.style.display = 'none'; // Ocultar el botón
            }
        } else {
            if (btnAsignar) {
                btnAsignar.style.display = 'block'; // Mostrar el botón
            }
        }
    }

    // Nueva función para realizar las llamadas AJAX de forma genérica
    async function asignarRemoverMesero(idMesa, idMesero, action, meserosAsignadosContainer, nombreMesero = null, mesaIndividual) {
        console.log(`Realizando acción '${action}' para Mesa ID: ${idMesa}, Mesero ID: ${idMesero}...`); // <-- NUEVO
        try {
            const response = await fetch('../publico/index.php', { 
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: action, 
                    id_mesa: idMesa,
                    id_mesero: idMesero
                })
            });

            const data = await response.json();

            if (data.success) {
                console.log(`Operación '${action}' exitosa para Mesa ${idMesa}, Mesero ${idMesero}:`, data.message); // <-- MODIFICADO

                // Actualizar el DOM
                if (action === 'asignar_mesero') {
                    // Crea el nuevo elemento del mesero
                    const meseroItem = document.createElement('p');
                    meseroItem.className = 'mesero-item';
                    meseroItem.setAttribute('data-id-mesero', idMesero);
                    meseroItem.innerHTML = `
                        <i class="fas fa-user"></i>
                        <span class="nombre-mesero">${nombreMesero}</span>
                        <button class="btn-remover-mesero" title="Remover mesero" data-id-mesero="${idMesero}">
                            <i class="fas fa-times"></i>
                        </button>
                    `;
                    meserosAsignadosContainer.appendChild(meseroItem);
                } else if (action === 'remover_asignacion') {
                    // Elimina el elemento del mesero del DOM
                    const meseroItemToRemove = meserosAsignadosContainer.querySelector(`.mesero-item[data-id-mesero="${idMesero}"]`);
                    if (meseroItemToRemove) {
                        meseroItemToRemove.remove();
                    }
                }

                // Después de modificar el DOM, actualiza los estados
                actualizarEstadoVisualizacion(mesaIndividual);
                // Si el menú de meseros está abierto, actualiza los disponibles
                const menuMeseros = mesaIndividual.querySelector('.menu-meseros');
                if (menuMeseros && menuMeseros.classList.contains('activo')) {
                    actualizarMeserosDisponibles(menuMeseros, meserosAsignadosContainer);
                }
                
                return true; 
            } else {
                console.error('Error en la operación:', data.message);
                alert('Error: ' + data.message); 
                return false;
            }
        } catch (error) {
            console.error('Error en la petición AJAX:', error);
            alert('Hubo un problema de conexión al servidor.');
            return false;
        }
    }
});