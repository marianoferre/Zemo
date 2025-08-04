<?php

require_once '../modelos/mesa_modelo.php';

class MesaControlador {

    private $mesa_modelo;

    public function __construct(){
        $this->mesa_modelo = new MesaModelo();
    }

    public function obtener_mesas(){

        $mesas = $this->mesa_modelo->obtener_mesas();
        return $mesas;

    }

    public function obtener_mesas_libres(){

        $mesas = $this->mesa_modelo->obtener_mesas_libres();
        return $mesas;

    }

    public function obtener_mesas_ocupadas(){

        $mesas = $this->mesa_modelo->obtener_mesas_ocupadas();
        return $mesas;

    }

    public function actualizar_estado_mesa($id_mesa, $nuevo_estado){
       return  $this-> mesa_modelo -> cambiar_estado_mesa($id_mesa, $nuevo_estado);
        
        
    }
}



?>