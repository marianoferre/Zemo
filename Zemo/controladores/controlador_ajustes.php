<?php
require_once __DIR__ . '/../modelos/ModeloAjustes.php';

class ControladorAjustes {
    private $modeloAjustes;
    private $db;

    public function __construct($db) {
        $this->db = $db;
        $this->modeloAjustes = new ModeloAjustes($this->db);
    }

    public function mostrarAjustes() {
        $mensaje_password = ['tipo' => '', 'mensaje' => ''];
        $mensaje_username = ['tipo' => '', 'mensaje' => ''];
        $mensaje_pago = ['tipo' => '', 'mensaje' => ''];
        $id_usuario_actual_logueado = $_SESSION['usuario']['id'] ?? null; 
        $nombre_usuario_actual_logueado = $_SESSION['usuario']['nombre'] ?? ''; 

        if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion_form'])) {
            if (empty($id_usuario_actual_logueado)) {
                $mensaje_username = ['tipo' => 'error', 'mensaje' => 'Error: ID de usuario no disponible en la sesión.'];
            } else {
                switch ($_POST['accion_form']) {
                    case 'actualizar_perfil':
                        $new_username = $_POST['new_username'] ?? '';
                        $pass_actual = $_POST['pass_actual'] ?? '';
                        $new_pass = $_POST['new_pass'] ?? '';
                        $confirm_pass = $_POST['confirm_pass'] ?? '';

                        $hubo_intento_cambio_username = !empty($new_username) && $new_username !== $nombre_usuario_actual_logueado;
                        $hubo_intento_cambio_password = !empty($new_pass) || !empty($confirm_pass);

                        if ($hubo_intento_cambio_username) {                           
                            $mensaje_username = $this->modeloAjustes->cambiarNombreUsuario($id_usuario_actual_logueado, $new_username, $pass_actual);
                            if ($mensaje_username['tipo'] == 'exito') {
                                $_SESSION['usuario']['nombre'] = $new_username;                               
                                $nombre_usuario_actual_logueado = $new_username;
                            }
                        } else {
                            $mensaje_username = ['tipo' => 'exito', 'mensaje' => ''];
                        }

                        if ($hubo_intento_cambio_password) {
                            if (empty($pass_actual)) {
                                $mensaje_password = ['tipo' => 'error', 'mensaje' => 'Debe ingresar la contraseña actual para cambiar la contraseña.'];
                            } elseif ($new_pass !== $confirm_pass) {
                                $mensaje_password = ['tipo' => 'error', 'mensaje' => 'Las nuevas contraseñas no coinciden.'];
                            } else {                                
                                $mensaje_password = $this->modeloAjustes->cambiarContrasena($id_usuario_actual_logueado, $pass_actual, $new_pass);
                            }
                        } else {
                            $mensaje_password = ['tipo' => 'exito', 'mensaje' => ''];
                        }

                        $mensaje_final_perfil = '';
                        $tipo_final_perfil = '';

                        if ($mensaje_username['tipo'] == 'exito' && $mensaje_password['tipo'] == 'exito') {
                            if ($hubo_intento_cambio_username && $hubo_intento_cambio_password) {
                                $mensaje_final_perfil = 'Nombre de usuario y contraseña actualizados correctamente.';
                            } elseif ($hubo_intento_cambio_username) {
                                $mensaje_final_perfil = $mensaje_username['mensaje'];
                            } elseif ($hubo_intento_cambio_password) {
                                $mensaje_final_perfil = $mensaje_password['mensaje'];
                            } else {
                                $mensaje_final_perfil = 'No se realizaron cambios en el perfil.';
                            }
                            $tipo_final_perfil = 'exito';
                        } else {
                            $errores_acumulados = [];
                            if ($mensaje_username['tipo'] == 'error' && !empty($mensaje_username['mensaje'])) {
                                $errores_acumulados[] = $mensaje_username['mensaje'];
                            }
                            if ($mensaje_password['tipo'] == 'error' && !empty($mensaje_password['mensaje'])) {
                                $errores_acumulados[] = $mensaje_password['mensaje'];
                            }

                            if (!empty($errores_acumulados)) {
                                $mensaje_final_perfil = implode(' Además, ', $errores_acumulados);
                                $tipo_final_perfil = 'error';
                            } else {
                                $mensaje_final_perfil = 'No se realizaron cambios en el perfil.';
                                $tipo_final_perfil = 'exito';
                            }
                        }
                        
                        $mensaje_username = ['tipo' => $tipo_final_perfil, 'mensaje' => $mensaje_final_perfil];
                        $mensaje_password = ['tipo' => '', 'mensaje' => '']; 
                        break;

                    case 'agregar_metodo_pago':
                        $descripcion = $_POST['nueva_descripcion_pago'] ?? '';
                        $mensaje_pago = $this->modeloAjustes->AgregarMetodoDePago($descripcion);
                        break;

                    case 'actualizar_estado_metodos_pago':
                        $metodos_habilitados = $_POST['metodos_habilitados'] ?? [];
                        $mensaje_pago = $this->modeloAjustes->ActualizarEstado($metodos_habilitados);
                        break;

                    case 'eliminar_metodo_pago':
                        $id_metodo = $_POST['id_metodo_pago'] ?? null;
                        if ($id_metodo) {
                            $mensaje_pago = $this->modeloAjustes->EliminarMetodoDePago($id_metodo);
                        } else {
                            $mensaje_pago = ['tipo' => 'error', 'mensaje' => 'ID de método de pago no proporcionado para eliminar.'];
                        }
                        break;
                }
            }
        }

        $metodos_de_pago = $this->modeloAjustes->ObtenerMetodosDePago();

        require_once __DIR__ . '/../vistas/Compartidas/header.php';
        require_once __DIR__ . '/../vistas/Admin/ajustes.php';
        require_once __DIR__ . '/../vistas/Compartidas/footer.php';
    }
}
