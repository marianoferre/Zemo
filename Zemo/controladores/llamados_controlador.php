<?php

// Asegúrate de que la ruta al modelo sea correcta desde la ubicación del controlador
require_once '../modelos/llamados_modelo.php';
require_once '../modelos/usuario_modelo.php';

class LlamadosControlador {

    private $llamados_modelo;
    private $usuario_modelo;

    public function __construct() {
        // Instancia el modelo de llamadas de cliente cuando se crea una instancia de este controlador
        $this->llamados_modelo = new LlamadaClienteModelo();
        $this->usuario_modelo = new UsuarioModelo();
    }

 
   
    public function obtener_llamadas_activas() {
        return $this->llamados_modelo->obtener_llamadas_activas();
    }

    public function registrar_llamada_mesero($id_usuario, $id_mesa, $estado, $tipo_llamado) {
        return $this->llamados_modelo->registrar_llamada_mesero($id_usuario, $id_mesa, $estado, $tipo_llamado);
    }

    public function obtener_meseros_activos() {
        return $this->usuario_modelo->obtener_meseros_activos();
    }

    public function eliminar_llamada_mesero($id_usuario, $estado, $tipo_llamado) {
        return $this->llamados_modelo->eliminar_llamada_mesero($id_usuario, $estado, $tipo_llamado);
    }
}
?>