<?php 

    require_once 'conexion.php';

        class AsignacionMeseroModelo {

            private $conexion;

            public function __construct() {

                $conexion = New Conexion();
                $this->conexion = $conexion->conectar();
        }

        public function registrar_asignacion ($id_mesa, $id_mesero) {
            //  Verificar si el mesero ya está asignado a esta mesa
            $consulta = "SELECT COUNT(*) AS cantidad FROM asignaciones_meseros WHERE id_mesa = $id_mesa AND id_usuario = $id_mesero";
            $resultado = mysqli_query($this->conexion, $consulta);

            if (!$resultado) {
                error_log("Error al verificar asignación existente del mesero $id_mesero a mesa $id_mesa: " . mysqli_error($this->conexion));
                return false;
            }

            $fila = mysqli_fetch_assoc($resultado);
            if ($fila['cantidad'] > 0) {
                mysqli_free_result($resultado);
                // El mesero ya está asignado a esta mesa, consideramos que es un éxito
                return true;
            }
            mysqli_free_result($resultado); 
           

            // Verificar cuántos meseros ya están asignados a esta mesa (límite de 2)
            $consulta = "SELECT COUNT(*) AS cantidad_meseros FROM asignaciones_meseros WHERE id_mesa = $id_mesa";
            $resultado = mysqli_query($this->conexion, $consulta);

            if (!$resultado) {
                error_log("Error al contar meseros asignados a mesa $id_mesa: " . mysqli_error($this->conexion));
                return false;
            }

            $fila = mysqli_fetch_assoc($resultado);
            $cantidad = $fila['cantidad_meseros'];
            mysqli_free_result($resultado); // Liberar el resultado

            // Si ya hay 2 meseros, no se puede asignar uno más
            if ($cantidad >= 2) {
                error_log("Límite de 2 meseros alcanzado para la mesa $id_mesa. No se puede asignar más.");
                return false; // Límite alcanzado
            }
           
          

            // Si todo lo anterior está bien, proceder con la inserción
            $consulta = "INSERT INTO asignaciones_meseros (id_mesa, id_usuario, hora_asignacion) VALUES ($id_mesa, $id_mesero, NOW())";
            $resultado = mysqli_query ($this-> conexion , $consulta);

            if ($resultado) {
                return true;
            } else {
                error_log("Error al registrar asignación de mesa $id_mesa a usuario $id_mesero: " . mysqli_error($this->conexion));
                return false;
            }
        }

        public function obtener_meseros_asignados($id_mesa) {

            $meseros_asignados=[];

            $consulta = "SELECT U.id_usuario, U.nombre FROM usuario as u
                         JOIN asignaciones_meseros as am
                         ON am.id_usuario = u.id_usuario
                         WHERE am.id_mesa = $id_mesa
                         ORDER BY am.hora_asignacion DESC"; 
                        
                     
            $resultado = mysqli_query ($this->conexion, $consulta);

            if($resultado) { 

                while ($fila = mysqli_fetch_assoc($resultado)) {

                    $meseros_asignados[] = $fila;

                }

                mysqli_free_result($resultado);
                return $meseros_asignados; 

            } else {

                error_log("Error al obtener meseros asignados para mesa ID $id_mesa: " . mysqli_error($this->conexion));
                return []; // Retornamos un array vacío en caso de error
             }

        }

        public function eliminar_asignacion($id_mesa, $id_mesero){
            
            $consulta = "DELETE FROM asignaciones_meseros WHERE id_mesa = $id_mesa and id_usuario = $id_mesero";
            $resultado = mysqli_query ($this->conexion, $consulta);

            if($resultado){
                 // devuelve el número de filas afectadas por la última operación.
                if ( mysqli_affected_rows($this->conexion)>0){

                    return true;// Se eliminó al menos una asignación
                }else {
                     //No se eliminó ninguna fila (la asignación no existía, pero la consulta fue exitosa)
                    error_log("Intento de eliminar asignación que no existe para mesa $id_mesa y usuario $id_mesero.");
                    return false; }
                    // Puedes decidir si esto es 'true' o 'false'. Por ahora, si no existe, no se eliminó, así que 'false'.
           
            }else {
                error_log("Error al eliminar asignación de mesa $id_mesa a usuario $id_mesero" . mysqli_error($this->conexion));
                return false;
            }
        }
    }
?>