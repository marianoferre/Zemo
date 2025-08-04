<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'mesero') {
    header('Location: ../publico/login.php');
    exit();
}

require_once '../modelos/mesa_modelo.php';
require_once '../modelos/pedido_modelo.php';

$id_usuario = $_SESSION['usuario']['id'];
$nombre_usuario = $_SESSION['usuario']['nombre'] ?? 'Usuario';

$mesaModelo = new MesaModelo();
$pedidoModelo = new PedidoModelo();

// Obtener mesas asignadas al mozo desde la base de datos
$mesasAsignadas = $mesaModelo->obtenerMesasAsignadasAlMozo($id_usuario);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mesas asignadas</title>
    <link rel="stylesheet" href="../publico/css/mesero.css?v=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>

<header class="top-bar">
    <h1 class="top-bar-title">Mis Mesas</h1>
    <aside class="menu-lateral">
        <div class="logo">
            <h2><i class="fas fa-hamburger"></i> Mesero</h2>
        </div>
        <nav class="navegacion">
            <a href="#" class="elemento-nav activo">
                <i class="fas fa-th"></i> Mesas Asignadas
            </a>
            <a href="#" class="elemento-nav" id="btn-actualizar-mesas">
                <i class="fas fa-sync-alt"></i> Actualizar
            </a>
        </nav>
        <div class="logout-container" style="position:absolute;bottom:20px;left:0;width:100%;text-align:center;">
            <hr class="sidebar-divider" style="border: none; border-top: 1px solid #eee; width: 80%; margin: 0 auto 10px auto;">
            <a href="../controladores/logout_controlador.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Cerrar sesión
            </a>
        </div>
    </aside>
    <div class="menu-container">
        <button id="menu-btn" class="menu-btn">☰</button>
        <nav id="menu-dropdown" class="menu-dropdown">
            <ul>
                <li class="menu-user-info">👤 Hola, <?= htmlspecialchars($nombre_usuario) ?></li>
                <li onclick="actualizarPedidos(); document.getElementById('menu-dropdown').classList.remove('show');"><a>🔄 Actualizar Ahora</a></li>
                <li><a href="../controladores/logout_controlador.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </nav>
    </div>
    <div id="alerta-caja-flotante" class="alerta-caja-flotante" style="display:none;"></div>
    <div id="toast-entrega" class="toast-entrega" style="display:none;"></div>
    <div id="toast-entrega-container" class="toast-entrega-container"></div>
</header>
<div id="mesas-alerta-badges" class="mesas-alerta-badges"></div>

<main class="main-content">
    <!-- ✅ Cartel de confirmación -->
    <?php if (isset($_GET['confirmado']) && $_GET['confirmado'] == 1): ?>
        <div class="mensaje-exito">
            ✅ Pedido confirmado y enviado a cocina.
        </div>
    <?php endif; ?>

    <?php if (empty($mesasAsignadas)): ?>
        <p class="no-mesas">No tienes mesas asignadas.</p>
    <?php else: ?>
        <div class="mesas-grid">
            <?php foreach ($mesasAsignadas as $mesa): ?>
                <div class="mesa-card" data-estado="<?= htmlspecialchars($mesa['estado']) ?>" data-mesaid="<?= htmlspecialchars($mesa['id']) ?>">
                    <h3>
                        <span>Mesa #<?= htmlspecialchars($mesa['numero_mesa']) ?></span>
                        <span class="estado-mesa-badge estado-<?= strtolower($mesa['estado']) ?>">
                            <?= ucfirst(htmlspecialchars($mesa['estado'])) ?>
                        </span>
                    </h3>
                    <p>Capacidad: <?= htmlspecialchars($mesa['capacidad']) ?></p>

                    <?php if (strtolower($mesa['estado']) === 'ocupada'): ?>
                        <button class="liberar-mesa-btn" onclick="liberarMesa(<?= htmlspecialchars($mesa['id']) ?>, this)">
                            <span class="icono-liberar">🪑</span> Liberar mesa
                        </button>
                    <?php endif; ?>

                    <form action="../controladores/crear_carrito_controlador.php" method="POST" class="crear-pedido-form">
                        <input type="hidden" name="id_mesa" value="<?= htmlspecialchars($mesa['id']) ?>">
                        <button type="submit" class="boton-mas">+</button>
                    </form>

                    <h4>Pedidos:</h4>
                    <button type="button" class="toggle-pedidos-btn" onclick="togglePedidos(this)">▼ Ver pedidos</button>
                    <div class="lista-pedidos" data-idmesa="<?= htmlspecialchars($mesa['id']) ?>" style="display: none;">
                        <p>Cargando pedidos...</p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<script>
console.log('JS de mesero.php cargado');
// --- SISTEMA DE ACTUALIZACIÓN DE ACTIVIDAD ---
let actividadTimeout;
function actualizarActividadUsuario() {
    // Debounce: cancelar timeout anterior y crear uno nuevo
    clearTimeout(actividadTimeout);
    actividadTimeout = setTimeout(() => {
        console.log('Llamando a actualizar_actividad_api.php');
        fetch('../api/actualizar_actividad_api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'}
        })
        .then(res => res.json())
        .catch(err => console.log('Error actualizando actividad:', err));
    }, 1000); // Esperar 1 segundo antes de hacer la llamada
}

// Actualizar actividad en eventos importantes
document.addEventListener('DOMContentLoaded', function() {
    actualizarActividadUsuario();
    
    // Actualizar en clicks de botones importantes
    document.addEventListener('click', function(e) {
        if (e.target.matches('.liberar-mesa-btn, .boton-entregar, .entregar-btn-ajax, .circulo-alerta, .boton-mas, .toggle-pedidos-btn')) {
            actualizarActividadUsuario();
        }
    });
});

if (window.location.search.includes('confirmado=1')) {
    const nuevaURL = window.location.href.replace(/[\?&]confirmado=1/, '');
    window.history.replaceState({}, document.title, nuevaURL);
}

setTimeout(() => {
    const mensaje = document.querySelector('.mensaje-exito');
    if (mensaje) mensaje.style.display = 'none';
}, 4000);

// Guardar mesas ya notificadas para no desplegar repetidamente
let mesasNotificadasEntrega = {};

function actualizarPedidos() {
    console.log('🔄 Actualizando pedidos...');
    actualizarActividadUsuario();
    
    let pedidosActualizados = 0;
    const totalPedidos = document.querySelectorAll('.lista-pedidos').length;
    
    document.querySelectorAll('.lista-pedidos').forEach(div => {
        const idMesa = div.dataset.idmesa;
        console.log(`Actualizando mesa ${idMesa}...`);

        const timestamp = new Date().getTime();
        fetch(`../api/pedidos_mesa_ajax.php?id_mesa=${idMesa}&t=${timestamp}`)
            .then(res => {
                if (!res.ok) {
                    throw new Error(`HTTP error! status: ${res.status}`);
                }
                return res.text();
            })
            .then(html => {
                div.innerHTML = html;
                pedidosActualizados++;
                console.log(`✅ Mesa ${idMesa} actualizada (${pedidosActualizados}/${totalPedidos})`);

                // Si hay un pedido 'Listo para entregar', desplegar la lista SOLO la primera vez
                if (html.includes('Listo para entregar')) {
                    if (!mesasNotificadasEntrega[idMesa]) {
                        div.style.display = 'block';
                        const toggleBtn = div.parentElement.querySelector('.toggle-pedidos-btn');
                        if (toggleBtn) toggleBtn.textContent = '▲ Ocultar pedidos';
                        
                        // Obtener el número de mesa desde la tarjeta
                        const mesaCard = div.closest('.mesa-card');
                        const numeroMesaSpan = mesaCard.querySelector('h3 span');
                        const numeroMesa = numeroMesaSpan ? numeroMesaSpan.textContent.replace('Mesa #', '') : idMesa;
                        
                        mostrarToastEntregaMinimal(numeroMesa);
                        mesasNotificadasEntrega[idMesa] = true;
                    }
                } else {
                    // Si ya no hay pedido listo para entregar, permitir notificar de nuevo en el futuro
                    delete mesasNotificadasEntrega[idMesa];
                }

            })
            .catch(err => {
                console.error(`❌ Error al actualizar mesa ${idMesa}:`, err);
                div.innerHTML = '<p style="color: red;">Error al cargar pedidos</p>';
                pedidosActualizados++;
            });
    });
}

// Lanzamos la actualización la primera vez que se carga la página
document.addEventListener('DOMContentLoaded', function() {
    actualizarPedidos();
});

setInterval(actualizarPedidos, 10000);

// --- Lógica para el menú hamburguesa ---
const menuBtn = document.getElementById('menu-btn');
const menuDropdown = document.getElementById('menu-dropdown');

menuBtn.addEventListener('click', (event) => {
    event.stopPropagation();
    menuDropdown.classList.toggle('show');
});

// Cierra el menú si se hace clic fuera de él
document.addEventListener('click', (event) => {
    if (!menuDropdown.contains(event.target) && !menuBtn.contains(event.target)) {
        menuDropdown.classList.remove('show');
    }
});

function togglePedidos(btn) {
    const pedidosDiv = btn.nextElementSibling;
    if (pedidosDiv.style.display === 'none') {
        pedidosDiv.style.display = 'block';
        btn.textContent = '▲ Ocultar pedidos';
    } else {
        pedidosDiv.style.display = 'none';
        btn.textContent = '▼ Ver pedidos';
    }
}

// --- ALERTAS DE LLAMADOS ---
const coloresAlertas = {
    
    'Validar pago': '#0d6efd', // azul (variante con espacio y mayúscula)
    'Pagar': '#28a745',        // verde
    'Ayuda': '#fd7e14 ',        // naranja
    'Caja': '#dc3545'          // rojo
};
const iconosAlertas = {
    
    'Validar pago': '✔️',
    'Pagar': '💲',
    'Ayuda': '❗',
    'Caja': '📄'
};

function renderizarAlertasLlamados(llamados) {
    console.log('🎨 Renderizando alertas de llamados:', llamados);
    console.log('Número de llamados:', llamados.length);
    
    // Limpiar alertas previas
    document.querySelectorAll('.alertas-llamados').forEach(e => e.innerHTML = '');
    let idsActuales = new Set();
    let hayCaja = false;
    let cajaLlamados = [];
    // Agrupar llamados por mesa
    const mesas = {};
    llamados.forEach(l => {
        console.log('Procesando llamado:', l);
        idsActuales.add(l.id_llamados);
        if (l.tipo_llamado === 'Caja') {
            hayCaja = true;
            cajaLlamados.push(l);
        }
        // Agrupar por ID de mesa pero guardar también el número de mesa
        if (!mesas[l.id_mesa]) {
            mesas[l.id_mesa] = {
                numero_mesa: l.numero_mesa,
                alertas: []
            };
        }
        if (l.tipo_llamado !== 'Caja') {
            mesas[l.id_mesa].alertas.push(l);
        }
    });
    console.log('Mesas agrupadas:', mesas);
    // Renderizar alertas por mesa
    Object.entries(mesas).forEach(([idMesa, mesaData]) => {
        const cont = document.querySelector('.mesa-card[data-mesaid="'+idMesa+'"] .alertas-llamados');
        if (cont) {
            mesaData.alertas.forEach(alerta => {
                const btn = document.createElement('button');
                btn.className = 'circulo-alerta';
                btn.style.backgroundColor = coloresAlertas[alerta.tipo_llamado] || '#6c757d';
                btn.title = alerta.tipo_llamado;
                btn.innerHTML = (iconosAlertas[alerta.tipo_llamado] || '🔔') + '<span class="texto-alerta">'+(alerta.tipo_llamado === 'validar_pago' ? 'Validar' : alerta.tipo_llamado)+'</span>';
                btn.onclick = () => borrarLlamado(alerta.id_llamados);
                cont.appendChild(btn);
            });
        }
    });
    // Renderizar alerta de caja flotante
    const cajaDiv = document.getElementById('alerta-caja-flotante');
    if (hayCaja) {
        cajaDiv.style.display = 'flex';
        cajaDiv.innerHTML = '';
        cajaLlamados.forEach(alerta => {
            const btn = document.createElement('button');
            btn.className = 'circulo-alerta grande';
            btn.style.backgroundColor = coloresAlertas['Caja'];
            btn.title = 'Caja';
            btn.innerHTML = iconosAlertas['Caja']; // Solo el ícono, sin texto
            btn.onclick = () => borrarLlamado(alerta.id_llamados);
            cajaDiv.appendChild(btn);
        });
    } else {
        cajaDiv.style.display = 'none';
    }
    // --- BADGES EN HEADER ---
    const badgesDiv = document.getElementById('mesas-alerta-badges');
    badgesDiv.innerHTML = '';
    const mesasConAlerta = Object.entries(mesas);
    // Guardar mesas con pedidos listos para entregar para desplegar y badge especial
    let mesasListasParaEntregar = [];
    mesasConAlerta.forEach(([idMesa, mesaData]) => {
        // Solo mostrar badges para mesas que están asignadas al mozo
        const mesaCard = document.querySelector('.mesa-card[data-mesaid="'+idMesa+'"]');
        if (!mesaCard) return; // Si no existe la mesa-card, no mostrar badge

        // Filtrar alertas: ignorar las de tipo 'Caja' para los badges
        const alertasSinCaja = mesaData.alertas.filter(a => a.tipo_llamado !== 'Caja');
        if (alertasSinCaja.length === 0) return;

        // Si hay un pedido listo para entregar, agregar a la lista
        if (alertasSinCaja.some(a => a.estado === 'Listo para entregar')) {
            mesasListasParaEntregar.push(idMesa);
        }

        // Prioridad: validar pago > pagar > ayuda
        let color = '#fd7e14'; // naranja por defecto (ayuda)
        if (alertasSinCaja.some(a => a.tipo_llamado === 'Validar pago' || a.tipo_llamado === 'validar_pago')) {
            color = '#0d6efd'; // azul
        } else if (alertasSinCaja.some(a => a.tipo_llamado === 'Pagar')) {
            color = '#28a745'; // verde
        }
        const badge = document.createElement('span');
        badge.className = 'badge-alerta-header';
        badge.textContent = '!' + mesaData.numero_mesa;
        badge.style.backgroundColor = color;
        badge.style.color = (color === '#fd7e14') ? '#212529' : '#fff';
        badgesDiv.appendChild(badge);
    });

    // Badge especial para mesas con pedido listo para entregar
    mesasListasParaEntregar.forEach(idMesa => {
        const mesaData = mesas[idMesa];
        const badge = document.createElement('span');
        badge.className = 'badge-alerta-header badge-entregar';
        badge.innerHTML = '🍽️ ' + mesaData.numero_mesa;
        badge.style.backgroundColor = '#1565c0';
        badge.style.color = '#fff';
        badge.title = 'Pedido listo para entregar';
        badgesDiv.appendChild(badge);
        // Desplegar automáticamente la lista de pedidos de esa mesa
        const mesaCard = document.querySelector('.mesa-card[data-mesaid="'+idMesa+'"]');
        if (mesaCard) {
            const toggleBtn = mesaCard.querySelector('.toggle-pedidos-btn');
            const pedidosDiv = mesaCard.querySelector('.lista-pedidos');
            if (pedidosDiv && pedidosDiv.style.display === 'none') {
                pedidosDiv.style.display = 'block';
                if (toggleBtn) toggleBtn.textContent = '▲ Ocultar pedidos';
            }
        }
    });
}

function borrarLlamado(id_llamados) {
    console.log('🗑️ Intentando borrar llamado ID:', id_llamados);
    actualizarActividadUsuario();
    fetch('../api/borrar_llamado_mesero_api.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id_llamados=' + encodeURIComponent(id_llamados)
    })
    .then(res => {
        console.log('Respuesta del servidor:', res);
        if (!res.ok) {
            throw new Error(`HTTP error! status: ${res.status}`);
        }
        return res.json();
    })
    .then(data => {
        console.log('Datos de respuesta:', data);
        if (data.success) {
            console.log('✅ Llamado borrado exitosamente');
            obtenerLlamadosMesero();
        } else {
            console.error('❌ Error al borrar:', data.error);
            alert('Error al borrar la alerta: ' + (data.error || 'Error desconocido'));
        }
    })
    .catch(error => {
        console.error('❌ Error de conexión:', error);
        alert('Error de conexión al borrar la alerta: ' + error.message);
    });
}

function obtenerLlamadosMesero() {
    console.log('🔄 Obteniendo llamados del mesero...');
    fetch('../api/llamados_mesero_api.php')
        .then(res => {
            console.log('Respuesta de la API:', res);
            return res.json();
        })
        .then(llamados => {
            console.log('Llamados recibidos:', llamados);
            renderizarAlertasLlamados(llamados);
        })
        .catch(error => {
            console.error('Error al obtener llamados:', error);
        });
}

// Insertar contenedores de alertas en cada mesa-card
function prepararContenedoresAlertas() {
    document.querySelectorAll('.mesa-card').forEach(card => {
        let idMesa = card.querySelector('input[name="id_mesa"]').value;
        card.setAttribute('data-mesaid', idMesa);
        if (!card.querySelector('.alertas-llamados')) {
            const div = document.createElement('div');
            div.className = 'alertas-llamados';
            div.style.display = 'flex';
            div.style.gap = '8px';
            div.style.marginBottom = '8px';
            card.insertBefore(div, card.querySelector('h4'));
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    prepararContenedoresAlertas();
    obtenerLlamadosMesero();
    setInterval( obtenerLlamadosMesero, 4000 );
});

function liberarMesa(idMesa, btn) {
    if (!confirm('¿Seguro que quieres liberar la mesa?')) return;
    actualizarActividadUsuario();
    btn.disabled = true;
    fetch('../api/liberar_mesa_api.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id_mesa=' + encodeURIComponent(idMesa)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('No se pudo liberar la mesa.');
            btn.disabled = false;
        }
    })
    .catch(() => {
        alert('Error al liberar la mesa.');
        btn.disabled = false;
    });
}

// Toasts minimalistas apilados para avisar entrega
function mostrarToastEntregaMinimal(numeroMesa) {
    const container = document.getElementById('toast-entrega-container');
    // Evitar duplicados
    if (container.querySelector('.toast-entrega-minimal[data-mesa="'+numeroMesa+'"]')) return;
    const toast = document.createElement('div');
    toast.className = 'toast-entrega-minimal';
    toast.setAttribute('data-mesa', numeroMesa);
    toast.innerHTML = `<span class="icono-toast">🍽️</span> <b>#${numeroMesa}</b> <button class="cerrar-toast" title="Cerrar">✖️</button>`;
    container.appendChild(toast);
    // Cerrar al hacer clic en la cruz
    toast.querySelector('.cerrar-toast').onclick = (e) => {
        e.stopPropagation();
        toast.remove();
    };
}
</script>

</body>
</html>