// Esperar a que el documento esté listo
document.addEventListener('DOMContentLoaded', function() {
    // 1. Obtener todos los elementos que necesitamos
    const botonLlamarMesero = document.getElementById('btn-llamar-mesero');
    const panelLlamarMeseros = document.getElementById('panel-llamar-meseros');
    const overlayPanelMeseros = document.getElementById('overlay-panel-meseros');
    const contadorLlamadas = document.getElementById('contador-llamadas-meseros');
    const botonCerrarPanel = document.getElementById('btn-cerrar-panel-meseros');
    const listaMeseros = panelLlamarMeseros.querySelectorAll('.mesero-llamada');
    
    // 2. Variables para contar meseros llamados
    let meserosLlamados = 0;

    // 3. Función para actualizar el contador de llamados activos de tipo 'Caja'
    async function actualizarContadorLlamadosCaja() {
        try {
            const resp = await fetch('../api/llamados_mesero_api.php?tipo_llamado=Caja');
            const data = await resp.json();
            let cantidad = 0;
            if (Array.isArray(data)) {
                cantidad = data.length;
            } else if (typeof data === 'object' && data.cantidad !== undefined) {
                cantidad = data.cantidad;
            }
            if (cantidad > 0) {
                contadorLlamadas.style.display = 'flex';
                contadorLlamadas.textContent = cantidad;
            } else {
                contadorLlamadas.style.display = 'none';
            }
        } catch (e) {
            contadorLlamadas.style.display = 'none';
        }
    }

    // 4. Función para abrir el panel de meseros
    function abrirPanel() {
        requestAnimationFrame(() => {
            panelLlamarMeseros.classList.add('activo');
            overlayPanelMeseros.classList.add('activo');
            document.body.style.overflow = 'hidden';
        });
    }

    // 5. Función para cerrar el panel de meseros
    function cerrarPanel() {
        panelLlamarMeseros.classList.remove('activo');
        overlayPanelMeseros.classList.remove('activo');
        document.body.style.overflow = '';
        actualizarContadorLlamadosCaja();
    }

    // 6. Evento para el botón de llamar mesero
    if (botonLlamarMesero) {
        botonLlamarMesero.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            if (panelLlamarMeseros.classList.contains('activo')) {
                cerrarPanel();
            } else {
                abrirPanel();
                actualizarContadorLlamadosCaja();
                sincronizarMeserosLlamadosCaja();
            }
        });
    }

    // 7. Evento para cerrar al hacer clic en el overlay
    if (overlayPanelMeseros) {
        overlayPanelMeseros.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            cerrarPanel();
        });
    }

    // 8. Evento para el botón de cerrar
    if (botonCerrarPanel) {
        botonCerrarPanel.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            cerrarPanel();
        });
    }

    // 9. Eventos para cada mesero en la lista del panel
    listaMeseros.forEach(function(mesero) {
        mesero.addEventListener('click', async function(e) {
            e.preventDefault();
            e.stopPropagation();
            const idMesero = this.getAttribute('id_usuario');
            if (!idMesero) {
                alert('No se pudo determinar el mesero para el llamado.');
                return;
            }
            // Si ya está marcado, eliminar el llamado
            if (this.classList.contains('llamado-activo')) {
                try {
                    const resp = await fetch('../publico/index.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            action: 'eliminar_llamada_mesero',
                            id_usuario: idMesero,
                            estado: 1,
                            tipo_llamado: 'Caja'
                        })
                    });
                    const data = await resp.json();
                    if (data.success) {
                        this.classList.remove('llamado-activo');
                        actualizarContadorLlamadosCaja();
                    } else {
                        alert('Error al eliminar el llamado: ' + (data.message || 'Intenta nuevamente.'));
                    }
                } catch (err) {
                    alert('Error de conexión al eliminar el llamado.');
                }
                return;
            }
            // Si no está marcado, registrar el llamado
            try {
                const resp = await fetch('../publico/index.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'registrar_llamada_mesero',
                        id_usuario: idMesero,
                        id_mesa: 'null',
                        estado: 1,
                        tipo_llamado: 'Caja'
                    })
                });
                const data = await resp.json();
                if (data.success) {
                    this.classList.add('llamado-activo');
                    actualizarContadorLlamadosCaja();
                } else {
                    alert('Error al registrar el llamado: ' + (data.message || 'Intenta nuevamente.'));
                }
            } catch (err) {
                alert('Error de conexión al registrar el llamado.');
            }
        });
    });

    // 10. Evento para cerrar con la tecla ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && panelLlamarMeseros.classList.contains('activo')) {
            cerrarPanel();
        }
    });

    // 11. Eventos para los enlaces de navegación
    const enlacesNavegacion = document.querySelectorAll('.navegacion .elemento-nav');
    enlacesNavegacion.forEach(function(enlace) {
        enlace.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            
            // Si no es el botón de llamar mesero y el panel está abierto, lo cerramos
            if (this.id !== 'btn-llamar-mesero' && panelLlamarMeseros.classList.contains('activo')) {
                cerrarPanel();
            }

            // Si es un enlace vacío y no es el botón de llamar mesero, prevenimos la acción
            if ((href === '#' || href === '') && this.id !== 'btn-llamar-mesero') {
                e.preventDefault();
            }
        });
    });

    // 12. Asegurar que el panel esté cerrado al cargar la página
    cerrarPanel();

    // Sincronizar el estado visual de los meseros con los llamados activos de tipo 'Caja'
    async function sincronizarMeserosLlamadosCaja() {
        try {
            const resp = await fetch('../api/llamados_mesero_api.php?tipo_llamado=Caja');
            const data = await resp.json();
            // Obtener IDs de usuarios con llamado activo
            const idsLlamados = new Set();
            data.forEach(llamado => {
                if (llamado.id_usuario) idsLlamados.add(String(llamado.id_usuario));
            });
            listaMeseros.forEach(function(mesero) {
                const idMesero = mesero.getAttribute('id_usuario');
                if (idsLlamados.has(idMesero)) {
                    mesero.classList.add('llamado-activo');
                } else {
                    mesero.classList.remove('llamado-activo');
                }
            });
        } catch (e) {
            // Si hay error, no modificar el estado visual
        }
    }
}); 