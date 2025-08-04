<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['error']) && $_GET['error'] === 'mesa_no_valida') {
    echo '<div style="color: red; text-align: center; margin-top: 20px; font-weight: bold;">La mesa seleccionada no existe. Por favor, escanee un código QR válido o consulte al personal.</div>';
}

// --- INICIO DEL MANEJO DE PETICIONES AJAX (POST con JSON) ---
// Este bloque ahora solo se ejecuta si la petición es POST y tiene el Content-Type 'application/json'
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false)) {
    header('Content-Type: application/json');

    require_once '../controladores/asignacion_controlador.php';
    require_once '../controladores/mesa_controlador.php';
    require_once '../controladores/pedido_controlador.php';
    require_once '../controladores/llamados_controlador.php';
    require_once '../modelos/conexion.php';

    $asignacion_controlador = new AsignacionControlador();
    $mesa_controlador = new MesaControlador();
    $pedido_controlador = new PedidoControlador();
    $llamados_controlador = new LlamadosControlador();

    $response = ['success' => false, 'message' => ''];
    $input = json_decode(file_get_contents('php://input'), true);

    if (isset($input['action'])) {
        $action = $input['action'];
        $id_mesa = $input['id_mesa'] ?? null;
        $id_mesero = $input['id_mesero'] ?? null;
        $tipo_llamada = $input['tipoLlamada'] ?? null;
        $id_pedidos = $input['id_pedidos'] ?? null; 

        switch ($action) {
            case 'asignar_mesero':
                if ($id_mesa && $id_mesero) {
                    if ($asignacion_controlador->registrar_asignacion($id_mesa, $id_mesero)) {
                        $response['success'] = true;
                        $response['message'] = 'Mesero asignado correctamente.';
                    } else {
                        $response['message'] = 'Error al asignar mesero.';
                    }
                } else {
                    $response['message'] = 'Datos incompletos para asignar mesero.';
                }
                break;

            case 'remover_asignacion':
                if ($id_mesa && $id_mesero) {
                    if ($asignacion_controlador->remover_asignacion($id_mesa, $id_mesero)) { 
                        $response['success'] = true;
                        $response['message'] = 'Asignación removida correctamente.';
                    } else {
                        $response['message'] = 'Error al remover asignación.';
                    }
                } else {
                    $response['message'] = 'Datos incompletos para remover asignación.';
                }
                break;
            
            case 'verificar_estado_mesa':
                if ($id_mesa) {
                    $estado_pedidos = $pedido_controlador->obtener_estado_mesa($id_mesa);
                    if ($estado_pedidos) {
                        $response['success'] = true;
                        $response['data'] = $estado_pedidos;
                        $response['message'] = 'Estado de pedidos de la mesa obtenido correctamente.';
                    } else {
                        $response['message'] = 'Error al obtener el estado de los pedidos de la mesa.';
                    }
                } else {
                    $response['message'] = 'ID de mesa no proporcionado para verificar estado.';
                }
                break;
            
            case 'obtener_llamadas_activas':
                $llamadas = $llamados_controlador->obtener_llamadas_activas();
                echo json_encode($llamadas);
                exit;
                break;
            
            case 'liberar_mesa':
                if ($id_mesa) {
                    if ($mesa_controlador->actualizar_estado_mesa($id_mesa, 'libre')) {
                        $response['success'] = true;
                        $response['message'] = 'Mesa liberada correctamente.';
                    } else {
                        $response['message'] = 'Error al liberar la mesa. Puede que ya estuviera libre o no se encontró.';
                    }
                } else {
                    $response['message'] = 'ID de mesa no proporcionado para liberar.';
                }
                break;

            case 'obtener_pedidos_json':
                $pedido_controlador->obtener_pedidos_json();
                break;
            
            case 'actualizar_estado_pedido':
                $pedido_controlador->procesarAccion($input);
                break;
            
            case 'registrar_pago':
                $pedido_controlador->procesarAccion($input);
                break;
            
            case 'obtener_metodos_pago':
                $pedido_controlador->obtener_metodos_pago_json();
                break;
            
            case 'registrar_llamada_mesero':
                if (isset($input['id_usuario']) && isset($input['id_mesa']) && isset($input['estado']) && isset($input['tipo_llamado'])) {
                    if ($llamados_controlador->registrar_llamada_mesero($input['id_usuario'], $input['id_mesa'], $input['estado'], $input['tipo_llamado'])) {
                        echo json_encode(['success' => true, 'message' => 'Llamada registrada correctamente.']);
                        exit;
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Error al registrar la llamada.']);
                        exit;
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => 'Datos incompletos para registrar la llamada.']);
                    exit;
                }
                break;

            case 'eliminar_llamada_mesero':
                if (isset($input['id_usuario']) && isset($input['estado']) && isset($input['tipo_llamado'])) {
                    if ($llamados_controlador->eliminar_llamada_mesero($input['id_usuario'], $input['estado'], $input['tipo_llamado'])) {
                        echo json_encode(['success' => true, 'message' => 'Llamada eliminada correctamente.']);
                        exit;
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Error al eliminar la llamada.']);
                        exit;
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => 'Datos incompletos para eliminar la llamada.']);
                    exit;
                }
                break;

            default:
                $response['message'] = 'Acción no reconocida.';
                break;
        }
    } else {
        $response['message'] = 'No se especificó ninguna acción.';
    }

    echo json_encode($response);
    exit;
}
// --- FIN DEL MANEJO DE PETICIONES AJAX (POST con JSON) ---


// --- LÓGICA DE DESPACHO PRINCIPAL PARA PETICIONES REGULARES (GET/navegación y POST de formularios) ---

if (isset($_GET['token_cliente']) && !empty($_GET['token_cliente'])) {
    $token = htmlspecialchars(trim($_GET['token_cliente']));
    $_SESSION['token_cliente'] = $token;
    header('Location: ../vistas/cliente.php');
    exit();
}

if (isset($_GET['id_mesa']) && !empty($_GET['id_mesa'])) {
    $id_mesa = intval($_GET['id_mesa']);
    $id_cliente = rand(1000, 9999);
    $_SESSION['id_mesa'] = $id_mesa;
    $_SESSION['numero_mesa'] = $id_mesa;
    $_SESSION['id_cliente'] = $id_cliente;
    $_SESSION['token_cliente'] = bin2hex(random_bytes(8));
    header('Location: ../vistas/cliente.php');
    exit;
}

if (isset($_SESSION['usuario']['nombre']) && !empty($_SESSION['usuario']['nombre'])) {
    // Redirección automática según el rol si no se especifica 'accion'
    if (!isset($_GET['accion'])) {
        $rol = $_SESSION['usuario']['rol'] ?? '';
        switch ($rol) {
            case 'admin':
                header('Location: index.php?accion=gestion_usuarios');
                exit();
            case 'cajero':
                header('Location: index.php?accion=dashboard_cajero');
                exit();
            case 'mesero':
                header('Location: index.php?accion=dashboard_mesero');
                exit();
            default:
                header('Location: logout.php');
                exit();
        }
    }
    require_once '../modelos/conexion.php';
    $db_conexion = (new Conexion())->conectar();

    require_once '../controladores/controlador_usuario.php';
    require_once '../controladores/controlador_productos.php';
    require_once '../controladores/controlador_mesa.php';
    require_once '../controladores/controlador_informe.php';
    require_once '../controladores/controlador_ajustes.php';

    $controlador_Usuario = new ControladorUsuario($db_conexion);
    $controlador_Productos = new ControladorProductos($db_conexion);
    $controlador_Mesa = new ControladorMesa($db_conexion);
    $controlador_Informe = new ControladorInforme($db_conexion);
    $controlador_Ajustes = new ControladorAjustes($db_conexion);

    $accion = $_GET['accion'] ?? 'gestion_usuarios';

    switch ($accion) {
        case 'gestion_usuarios':
            $controlador_Usuario->MostrarGestionUsuarios();
            break;
        case 'nuevo_usuario':
            $controlador_Usuario->NuevoUsuario();
            break;
        case 'obtener_usuario_edicion':
            $controlador_Usuario->ObtenerUsuarioParaEdicion();
            break;
        case 'actualizar_usuario':
            $controlador_Usuario->ActualizarUsuario();
            break;
        case 'eliminar_usuario':
            $controlador_Usuario->EliminarUsuario();
            break;
        case 'gestion_menu':
            $controlador_Productos->MostrarGestionMenu();
            break;
        case 'nuevo_plato':
            $controlador_Productos->NuevoPlato();
            break;
        case 'obtener_plato_edicion':
            $controlador_Productos->ObtenerPlatoParaEdicion();
            break;
        case 'actualizar_plato':
            $controlador_Productos->ActualizarPlato();
            break;
        case 'eliminar_plato':
            $controlador_Productos->EliminarPlato();
            break;
        case 'gestion_mesas':
            $controlador_Mesa->MostrarGestionMesas();
            break;
        case 'nueva_mesa':
            $controlador_Mesa->NuevaMesa();
            break;
        case 'obtener_mesa_edicion':
            $controlador_Mesa->ObtenerMesaParaEdicion();
            break;
        case 'actualizar_mesa':
            $controlador_Mesa->ActualizarMesa();
            break;
        case 'eliminar_mesa':
            $controlador_Mesa->EliminarMesa();
            break;
        case 'mostrar_informe':
            $controlador_Informe->mostrarInforme();
            break;
        case 'ajustes_sistema':
            $controlador_Ajustes->mostrarAjustes();
            break;
        case 'contacto':
            include __DIR__ . '/../vistas/Admin/contacto.php';
            break;
        case 'dashboard_mesero':
            require_once __DIR__ . '/../vistas/mesero.php';
            break;
        case 'dashboard_cajero':
            require_once __DIR__ . '/../vistas/cajero.php';
            break;
        default:
            header('Location: index.php?accion=gestion_usuarios');
            exit();
            break;
    }

    if (isset($db_conexion) && is_object($db_conexion)) {
        mysqli_close($db_conexion);
    }
    exit();
}

$accion = $_GET['accion'] ?? '';
if ($accion === 'validar_login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once '../controladores/login_controlador.php';
}

// Mostrar login si hay error de login, aunque haya sesión activa
if (isset($_SESSION['error_login'])) {
    // Destruir cualquier sesión de usuario previa para evitar conflictos
    unset($_SESSION['usuario']);
    require_once __DIR__ . '/../publico/login.php';
    exit();
}

require_once __DIR__ . '/../publico/login.php';
exit();

?>