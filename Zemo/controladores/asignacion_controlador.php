<?php 

require_once '../modelos/asignacion_mesero_modelo.php';
require_once '../modelos/usuario_modelo.php';

    class AsignacionControlador {

        private $asignacion_modelo;
        private $usuario_modelo;

        public function __construct(){
             $this->asignacion_modelo = new AsignacionMeseroModelo();
             $this->usuario_modelo = new UsuarioModelo();
        }


        public function obtener_meseros_activos(){

           return $this->usuario_modelo->obtener_meseros_activos();
            

        }

        public function registrar_asignacion($id_mesa, $id_mesero) {
            return $this->asignacion_modelo->registrar_asignacion($id_mesa, $id_mesero);


        }
        public function obtener_meseros_asignados($id_mesa){

            return $this->asignacion_modelo->obtener_meseros_asignados($id_mesa);
             
 
         }

         public function remover_asignacion($id_mesa, $id_mesero) {
            return $this->asignacion_modelo->eliminar_asignacion($id_mesa, $id_mesero);
         }
    }
?>