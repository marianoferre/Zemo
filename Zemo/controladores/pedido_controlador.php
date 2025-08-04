<?php

require_once '../modelos/pedido_modelo.php';
require_once '../modelos/usuario_modelo.php'; // Necesario para actualizar la última actividad

class PedidoControlador {

    private $pedido_modelo;
    private $usuario_modelo; // Añade una propiedad para el modelo de usuario

    public function __construct(){
        $this->pedido_modelo = new PedidoModelo();
        $this->usuario_modelo = new UsuarioModelo(); // Instancia el modelo de usuario aquí
    }

    public function obtener_estado_mesa($id_mesa){
        return $this->pedido_modelo->obtener_estado_mesa($id_mesa);
    }

    public function obtener_todos_los_pedidos(){
        return $this->pedido_modelo->obtener_todos_los_pedidos();
    }

    // Este método ya estaba y es llamado correctamente desde publico/index.php
    public function obtener_pedidos_json() {
        $pedidos = $this->pedido_modelo->obtener_todos_los_pedidos();
        header('Content-Type: application/json');
        echo json_encode($pedidos);
        exit; // Es importante que este exit permanezca aquí, ya que publico/index.php no debe seguir ejecutándose para esta petición AJAX
    }

    /**
     * Método para procesar las acciones POST relacionadas con pedidos y pagos.
     * Este método será llamado desde un archivo como publico/index.php o un enrutador.
     */
    public function procesarAccion($input = null) {
        // La verificación de sesión se maneja en index.php antes de llamar este método
        $id_cajero_logueado = $_SESSION['usuario']['id'];
        
        try {
            $this->usuario_modelo->actualizar_ultima_actividad($id_cajero_logueado);
        } catch (Exception $e) {
            // Silenciar error si no se puede actualizar la actividad
        }

        // Si no se proporciona input como parámetro, intentar leerlo del cuerpo de la petición
        if ($input === null) {
            $input = json_decode(file_get_contents('php://input'), true);
        }
        
        $accion = $input['action'] ?? '';

        switch ($accion) {
            case 'registrar_pago':
                $id_pedidos = $input['id_pedidos'] ?? null;
                $metodo_pago_descripcion = $input['metodo_pago'] ?? '';
                $monto_pagado = $input['monto_pagado'] ?? null;

                if ($id_pedidos && $metodo_pago_descripcion && is_numeric($monto_pagado) && $monto_pagado >= 0) {
                    $id_metodo_pago = $this->pedido_modelo->obtener_id_metodo_pago_por_descripcion($metodo_pago_descripcion);

                    if ($id_metodo_pago !== null) {
                        $registro_exitoso = $this->pedido_modelo->registrar_pago_pedido(
                            $id_pedidos,
                            $id_cajero_logueado,
                            $id_metodo_pago,
                            (float)$monto_pagado
                        );

                        if ($registro_exitoso) {
                            echo json_encode(['success' => true, 'message' => "Pago registrado exitosamente para el pedido ID: $id_pedidos."]);
                        } else {
                            echo json_encode(['success' => false, 'message' => "Error al registrar el pago o el pedido ya fue pagado/está pendiente. ID: $id_pedidos."]);
                        }
                    } else {
                        echo json_encode(['success' => false, 'message' => "Método de pago '$metodo_pago_descripcion' no encontrado."]);
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => "Datos incompletos o inválidos para registrar el pago."]);
                }
                break;

            case 'cancelar_pago':
                $id_pedidos = $input['id_pedidos'] ?? null;

                if ($id_pedidos) {
                    $cancelacion_exitosa = $this->pedido_modelo->cancelar_pago_pedido($id_pedidos);
                    
                    if ($cancelacion_exitosa) {
                        echo json_encode(['success' => true, 'message' => "Pago del pedido ID $id_pedidos cancelado exitosamente."]);
                    } else {
                        echo json_encode(['success' => false, 'message' => "Error al cancelar el pago del pedido ID $id_pedidos."]);
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => "ID de pedido no proporcionado para cancelar el pago."]);
                }
                break;

            case 'actualizar_estado_pedido':
                $id_pedidos = $input['id_pedidos'] ?? null;
                $nuevo_estado = $input['nuevo_estado'] ?? '';

                error_log("Actualizando estado del pedido ID: $id_pedidos a: $nuevo_estado");

                if ($id_pedidos && $nuevo_estado) {
                    $actualizacion_exitosa = $this->pedido_modelo->actualizar_estado_pedido_principal($id_pedidos, $nuevo_estado);
                    
                    error_log("Resultado de actualización: " . ($actualizacion_exitosa ? 'exitoso' : 'fallido'));
                    
                    if ($actualizacion_exitosa) {
                        echo json_encode(['success' => true, 'message' => "Estado del pedido ID $id_pedidos actualizado a '$nuevo_estado' exitosamente."]);
                    } else {
                        echo json_encode(['success' => false, 'message' => "Error al actualizar el estado del pedido ID $id_pedidos a '$nuevo_estado'."]);
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => "Datos incompletos para actualizar el estado del pedido."]);
                }
                break;

            default:
                echo json_encode(['success' => false, 'message' => 'Acción POST no reconocida para el controlador de pedidos.']);
                break;
        }
        exit;
    }

    public function obtener_metodos_pago_json() {
        $metodos = $this->pedido_modelo->obtener_metodos_pago_habilitados();
        header('Content-Type: application/json');
        echo json_encode($metodos);
        exit;
    }

    /**
     * Verifica el estado de pago de un pedido específico
     * @param int $id_pedidos El ID del pedido
     */
    public function verificar_estado_pago_json($id_pedidos) {
        $estado = $this->pedido_modelo->verificar_estado_pago_pedido($id_pedidos);
        header('Content-Type: application/json');
        echo json_encode($estado);
        exit;
    }
}
?>