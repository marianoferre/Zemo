<?php 
require_once 'conexion.php';
require_once 'mesa_modelo.php';
require_once '../vistas/includes/funciones.php'; // Asegúrate de que este path sea correcto

class PedidoModelo {

    private $conectar;

    public function __construct(){
        $conexion = new Conexion();
          $this->conectar = $conexion->conectar();
    }

    public function obtener_estado_mesa($id_mesa){
        $respuesta = [
            'todos_pagados'=> false,
            'todos_entregados'=>false,
            'tienen_pedidos_activos'=> false 
        ];

        $consulta = "SELECT COUNT(id_pedidos) AS total_pedidos FROM pedidos WHERE id_mesa = $id_mesa";
        $resultado = mysqli_query ($this->conectar, $consulta);

        if (!$resultado) {
            error_log("Error al contar pedidos para mesa ID $id_mesa: " . mysqli_error($this->conectar));
            return $respuesta; 
        }

    $filaTotalPedidos = mysqli_fetch_assoc($resultado);
    $totalPedidos = $filaTotalPedidos['total_pedidos'];
    mysqli_free_result($resultado); 

     $respuesta['tiene_pedidos_activos'] = ($totalPedidos > 0);

     $consulta = "SELECT COUNT(id_pedidos) AS pedidos_no_entregados FROM pedidos WHERE id_mesa = $id_mesa AND estado != 'Entregado'";
     $resultado = mysqli_query($this->conectar, $consulta);

     if (!$resultado) {
         error_log("Error al verificar entrega de pedidos para mesa ID $id_mesa: " . mysqli_error($this->conectar));
         return $respuesta; 
     }

     $filaEntregados = mysqli_fetch_assoc($resultado);
     $pedidosNoEntregados = $filaEntregados['pedidos_no_entregados'];
     mysqli_free_result($resultado); 

     $respuesta['todos_entregados'] = ($totalPedidos == 0 || $pedidosNoEntregados == 0);

     $consulta = "SELECT EXISTS (
                         SELECT 1
                         FROM pedidos p
                         JOIN pagos pg ON p.id_pedidos = pg.id_pedidos
                         WHERE p.id_mesa = $id_mesa AND pg.Estado_pago = 'Pendiente'
                      ) AS tiene_pago_pendiente";

     $resultado = mysqli_query($this->conectar, $consulta);

     if (!$resultado) {
         error_log("Error al verificar pagos pendientes para mesa ID $id_mesa: " . mysqli_error($this->conectar));
         return $respuesta; 
     }
     
     $filaPagos = mysqli_fetch_assoc($resultado);
     $tienePagoPendiente = $filaPagos['tiene_pago_pendiente'];
        mysqli_free_result($resultado);

     $respuesta['todos_pagados'] = ($totalPedidos == 0 || !$tienePagoPendiente);

     return $respuesta; 
 }
    
    public function obtener_todos_los_pedidos() {
        $pedidos = [];

        $consulta_pedidos = "
            SELECT 
                p.id_pedidos,
                p.id_mesa,
                m.numero_mesa,
                p.total,
                p.estado AS estado_preparacion, 
                p.fecha AS fecha_hora_creacion, 
                p.comentarios,
                pa.id_pago,
                pa.id_usuarios, 
                u.nombre, 
                pa.id_metodo_pago,
                mp.descripcion AS nombre_metodo_pago, 
                pa.Estado_pago,
                pa.hora AS fecha_hora_pago,
                pa.monto AS monto_pagado 
            FROM pedidos p
            JOIN mesa m ON p.id_mesa = m.id
            LEFT JOIN pagos pa ON p.id_pedidos = pa.id_pedidos
            LEFT JOIN usuario u ON pa.id_usuarios = u.id_usuario 
            LEFT JOIN metodo_pago mp ON pa.id_metodo_pago = mp.id_metodo_pago 
            ORDER BY p.fecha DESC; 
        ";
        
        $resultado_pedidos = mysqli_query($this->conectar, $consulta_pedidos);

        if (!$resultado_pedidos) {
            error_log("Error al obtener todos los pedidos: " . mysqli_error($this->conectar));
            return $pedidos;
        }

        while ($fila_pedido = mysqli_fetch_assoc($resultado_pedidos)) {
            $pedido_id = $fila_pedido['id_pedidos'];

            // Obtener productos asociados a este pedido
            $productos = [];
            $consulta_productos = "
                SELECT 
                    dp.cantidad,
                    pr.nombre AS nombre_producto, 
                    pr.precio AS precio_unitario
                FROM detalle_pedidos dp
                JOIN productos pr ON dp.id_producto = pr.id_producto 
                WHERE dp.id_pedidos = $pedido_id;
            ";
            $resultado_productos = mysqli_query($this->conectar, $consulta_productos);
            if ($resultado_productos) {
                while ($fila_producto = mysqli_fetch_assoc($resultado_productos)) {
                    $productos[] = [
                        'nombre_producto' => $fila_producto['nombre_producto'],
                        'cantidad' => (int)$fila_producto['cantidad'],
                        'precio_unitario' => (float)$fila_producto['precio_unitario']
                    ];
                }
                mysqli_free_result($resultado_productos);
            }
            $fila_pedido['productos'] = $productos;

            // Determinar el estado de pago para el frontend
            if ($fila_pedido['Estado_pago'] === null || $fila_pedido['Estado_pago'] === '') { // Añadir verificación de string vacío
                $fila_pedido['estado_pago_frontend'] = 'En espera';
            } else {
                $fila_pedido['estado_pago_frontend'] = $fila_pedido['Estado_pago'];
            }
            
            $fila_pedido['monto_pagado'] = (float)$fila_pedido['monto_pagado'];

            $pedidos[] = $fila_pedido;
        }
        mysqli_free_result($resultado_pedidos);

        return $pedidos;
    }

    /**
     * Obtiene todos los detalles de un pedido específico, incluyendo los productos.
     * @param int $id_pedido El ID del pedido.
     * @return array|null Un array asociativo con los detalles del pedido y sus productos, o null si no se encuentra.
     */
    public function obtener_detalle_de_pedido($id_pedido) {
        // Sanitizar el ID del pedido para evitar inyección SQL
        $id_pedido_sanitized = mysqli_real_escape_string($this->conectar, $id_pedido);

        // Consulta para obtener los datos principales del pedido
        $consulta_pedido = "
            SELECT 
                p.id_pedidos,
                p.id_mesa,
                m.numero_mesa,
                p.total,
                p.estado AS estado_preparacion,
                p.fecha AS fecha_creacion
            FROM pedidos p
            JOIN mesa m ON p.id_mesa = m.id
            WHERE p.id_pedidos = $id_pedido_sanitized;
        ";
        
        $resultado_pedido = mysqli_query($this->conectar, $consulta_pedido);

        if (!$resultado_pedido) {
            error_log("Error al obtener detalle principal del pedido ID $id_pedido: " . mysqli_error($this->conectar));
            return null;
        }

        $pedido = mysqli_fetch_assoc($resultado_pedido);
        mysqli_free_result($resultado_pedido);

        if (!$pedido) {
            return null; // Pedido no encontrado
        }

        // Ahora obtener los productos asociados a este pedido
        $pedido['productos'] = [];
        $consulta_productos = "
            SELECT 
                dp.cantidad,
                pr.nombre AS nombre_producto, 
                pr.precio AS precio_unitario
            FROM detalle_pedidos dp
            JOIN productos pr ON dp.id_producto = pr.id_producto 
            WHERE dp.id_pedidos = $id_pedido_sanitized;
        ";
        
        $resultado_productos = mysqli_query($this->conectar, $consulta_productos);

        if ($resultado_productos) {
            while ($fila_producto = mysqli_fetch_assoc($resultado_productos)) {
                $pedido['productos'][] = [
                    'nombre_producto' => $fila_producto['nombre_producto'],
                    'cantidad' => (int)$fila_producto['cantidad'],
                    'precio_unitario' => (float)$fila_producto['precio_unitario']
                ];
            }
            mysqli_free_result($resultado_productos);
        } else {
            error_log("Error al obtener productos para pedido ID $id_pedido: " . mysqli_error($this->conectar));
        }

        return $pedido;
    }


     /**
     * Registra un pago para un pedido específico en la tabla `pagos`.
     * @param int $id_pedidos El ID del pedido a pagar.
     * @param int $id_usuarios El ID del usuario (cajero) que realiza el pago.
     * @param int $id_metodo_pago El ID del método de pago.
     * @param float $monto El monto total pagado.
     * @return bool True si el pago se registró exitosamente, false en caso contrario.
     * EXPLICACIÓN:
     * Esta función maneja la inserción de un nuevo registro de pago en la tabla `pagos`.
     * Antes de insertar, verifica si ya existe un pago 'Pagado' o 'Pendiente' para ese pedido
     * para evitar duplicidades. El estado inicial del pago siempre será 'Pagado' al registrarlo.
     */
    public function registrar_pago_pedido($id_pedidos, $id_usuarios, $id_metodo_pago, $monto) {
        // Sanitizar y validar entradas
        $id_pedidos = mysqli_real_escape_string($this->conectar, $id_pedidos);
        $id_usuarios = !empty($id_usuarios) ? mysqli_real_escape_string($this->conectar, $id_usuarios) : 'NULL';
        $id_metodo_pago = mysqli_real_escape_string($this->conectar, $id_metodo_pago);
        $monto = (float)$monto;

        // Verificar si ya existe un pago 'Pendiente' para este pedido
        $check_consulta = "SELECT id_pago FROM pagos WHERE id_pedidos = $id_pedidos AND Estado_pago = 'Pendiente'";
        $check_resultado = mysqli_query($this->conectar, $check_consulta);
        
        if (!$check_resultado) {
            return false;
        }
        
        if (mysqli_num_rows($check_resultado) > 0) {
            // Si existe un pago pendiente, actualizarlo a pagado
            $row = mysqli_fetch_assoc($check_resultado);
            $id_pago = $row['id_pago'];
            mysqli_free_result($check_resultado);
            
            // Construir la consulta UPDATE de forma segura
            $update_consulta = "UPDATE pagos SET Estado_pago = 'Pagado'";
            if ($id_usuarios !== 'NULL') {
                $update_consulta .= ", id_usuarios = $id_usuarios";
            }
            $update_consulta .= ", id_metodo_pago = $id_metodo_pago, monto = $monto, hora = NOW() WHERE id_pago = $id_pago";
            
            $ejecucion = mysqli_query($this->conectar, $update_consulta);
            return $ejecucion;
        }
        mysqli_free_result($check_resultado);

        // Si no hay pagos pendientes, verifica si ya existe uno pagado
        $check_pagado = "SELECT id_pago FROM pagos WHERE id_pedidos = $id_pedidos AND Estado_pago = 'Pagado'";
        $res_pagado = mysqli_query($this->conectar, $check_pagado);
        if ($res_pagado && mysqli_num_rows($res_pagado) > 0) {
            mysqli_free_result($res_pagado);
            return false; // Ya existe un pago en estado 'Pagado'
        }
        if ($res_pagado) mysqli_free_result($res_pagado);

        // Si no hay pagos duplicados, procede a insertar el nuevo registro de pago.
        $insert_consulta = "
            INSERT INTO pagos (id_pedidos, id_usuarios, id_metodo_pago, Estado_pago, monto, hora)
            VALUES ($id_pedidos, " . ($id_usuarios !== 'NULL' ? $id_usuarios : 'NULL') . ", $id_metodo_pago, 'Pagado', $monto, NOW()) 
        ";
        $ejecucion = mysqli_query($this->conectar, $insert_consulta);
        return $ejecucion;
    }

    /**
     * Actualiza el estado de un pago a 'Cancelado' en la tabla `pagos` y el estado de preparación
     * del pedido principal a 'Cancelado' en la tabla `pedidos`.
     * @param int $id_pedidos El ID del pedido cuyo pago se va a cancelar.
     * @return bool True si las actualizaciones se realizaron exitosamente, false en caso de error.
     */
    public function cancelar_pedido_completo($id_pedidos) {
        // Sanitizar el ID del pedido
        $id_pedidos = mysqli_real_escape_string($this->conectar, $id_pedidos);
        
        // Verificar que las tablas existan
        $check_tables = "SHOW TABLES LIKE 'pagos'";
        $result_pagos = mysqli_query($this->conectar, $check_tables);
        if (!$result_pagos || mysqli_num_rows($result_pagos) == 0) {
            error_log("La tabla 'pagos' no existe");
            return false;
        }
        mysqli_free_result($result_pagos);
        
        $check_tables = "SHOW TABLES LIKE 'pedidos'";
        $result_pedidos = mysqli_query($this->conectar, $check_tables);
        if (!$result_pedidos || mysqli_num_rows($result_pedidos) == 0) {
            error_log("La tabla 'pedidos' no existe");
            return false;
        }
        mysqli_free_result($result_pedidos);
        
        // Iniciar una transacción para asegurar la atomicidad
        mysqli_begin_transaction($this->conectar);

        try {
            // 1. Actualizar el estado de pago a 'Cancelado'
            $update_pago_consulta = "
            UPDATE pagos 
            SET Estado_pago = 'Cancelado'
                WHERE id_pedidos = $id_pedidos AND Estado_pago IN ('Pendiente', 'Pagado');
            ";
            $ejecucion_pago = mysqli_query($this->conectar, $update_pago_consulta);
            
            if (!$ejecucion_pago) {
                $error = mysqli_error($this->conectar);
                error_log("Error en consulta de pago para pedido ID $id_pedidos: $error");
                throw new Exception("Error al actualizar pago a 'Cancelado': " . $error);
            }

            // 2. Actualizar el estado de preparación del pedido principal a 'Cancelado'
            $update_pedido_consulta = "
                UPDATE pedidos
                SET estado = 'Cancelado'
                WHERE id_pedidos = $id_pedidos;
            ";
            $ejecucion_pedido = mysqli_query($this->conectar, $update_pedido_consulta);

            if (!$ejecucion_pedido) {
                $error = mysqli_error($this->conectar);
                error_log("Error en consulta de pedido para pedido ID $id_pedidos: $error");
                throw new Exception("Error al actualizar estado del pedido a 'Cancelado': " . $error);
            }

            // Si todo fue exitoso, confirmar la transacción
            mysqli_commit($this->conectar);
            return true;
        } catch (Exception $e) {
            // Si algo falla, revertir la transacción
            mysqli_rollback($this->conectar);
            error_log("Error en cancelar_pedido_completo para pedido ID $id_pedidos: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Cancela el pago de un pedido específico actualizando el Estado_pago a 'Cancelado'.
     * Este método es un alias de cancelar_pedido_completo para mantener compatibilidad.
     * @param int $id_pedidos El ID del pedido cuyo pago se va a cancelar.
     * @return bool True si la cancelación se realizó exitosamente, false en caso de error.
     */
    public function cancelar_pago_pedido($id_pedidos) {
        return $this->cancelar_pedido_completo($id_pedidos);
    }

    /**
     * Obtiene el ID del método de pago por su descripción.
     * @param string $descripcion_metodo La descripción del método de pago (ej. 'Efectivo').
     * @return int|null El ID del método de pago o null si no se encuentra.
     */
    public function obtener_id_metodo_pago_por_descripcion($descripcion_metodo) {
        $descripcion_metodo_escapado = mysqli_real_escape_string($this->conectar, $descripcion_metodo);
        $consulta = "SELECT id_metodo_pago FROM metodo_pago WHERE descripcion = '$descripcion_metodo_escapado'";
        $resultado = mysqli_query($this->conectar, $consulta);
        
        if (!$resultado) {
            error_log("Error al obtener ID de método de pago '$descripcion_metodo_escapado': " . mysqli_error($this->conectar));
            return null;
        }
        
        $fila = mysqli_fetch_assoc($resultado);
        mysqli_free_result($resultado);
        return $fila ? (int)$fila['id_metodo_pago'] : null;
    }

    /**
     * Obtiene el nombre del usuario y su rol por su ID.
     * @param int $id_usuario El ID del usuario.
     * @return array|null Un array asociativo con 'nombre' y 'rol' o null si no se encuentra.
     */
    public function obtener_datos_usuario_por_id($id_usuario) {
        $id_usuario_sanitized = mysqli_real_escape_string($this->conectar, $id_usuario);
        $consulta = "SELECT nombre, rol FROM usuario WHERE id_usuario = $id_usuario_sanitized";
        $resultado = mysqli_query($this->conectar, $consulta);
        
        if (!$resultado) {
            error_log("Error al obtener datos de usuario por ID $id_usuario: " . mysqli_error($this->conectar));
            return null;
        }
        
        $fila = mysqli_fetch_assoc($resultado);
        mysqli_free_result($resultado);
        return $fila ? $fila : null;
    }

    /**
     * Verifica el estado de pago de un pedido específico
     * @param int $id_pedidos El ID del pedido
     * @return array|null Array con información del estado de pago o null si no se encuentra
     */
    public function verificar_estado_pago_pedido($id_pedidos) {
        $id_pedidos = mysqli_real_escape_string($this->conectar, $id_pedidos);
        
        $consulta = "
            SELECT 
                p.id_pedidos,
                p.total,
                p.estado AS estado_preparacion,
                pa.Estado_pago,
                pa.monto AS monto_pagado,
                pa.hora AS fecha_pago,
                mp.descripcion AS metodo_pago
            FROM pedidos p
            LEFT JOIN pagos pa ON p.id_pedidos = pa.id_pedidos
            LEFT JOIN metodo_pago mp ON pa.id_metodo_pago = mp.id_metodo_pago
            WHERE p.id_pedidos = $id_pedidos
        ";
        
        $resultado = mysqli_query($this->conectar, $consulta);
        
        if (!$resultado) {
            error_log("Error al verificar estado de pago para pedido $id_pedidos: " . mysqli_error($this->conectar));
            return null;
        }
        
        $fila = mysqli_fetch_assoc($resultado);
        mysqli_free_result($resultado);
        
        return $fila;
    }

    /**
     * Devuelve los métodos de pago habilitados (para el select dinámico en el frontend)
     * @return array
     */
    public function obtener_metodos_pago_habilitados() {
        $metodos = [];
        $consulta = "SELECT id_metodo_pago, descripcion FROM metodo_pago WHERE habilitado = 1 ORDER BY id_metodo_pago ASC";
        $resultado = mysqli_query($this->conectar, $consulta);
        if ($resultado) {
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $metodos[] = $fila;
            }
            mysqli_free_result($resultado);
        }
        return $metodos;
    }

    /**
     * Actualiza el estado de preparación de un pedido en la tabla `pedidos`.
     * @param int $id_pedidos El ID del pedido.
     * @param string $nuevo_estado El nuevo estado del pedido.
     * @return bool True si la actualización se realizó exitosamente, false en caso de error.
     */
    public function actualizar_estado_pedido_principal($id_pedidos, $nuevo_estado) {
        // Sanitizar entradas
        $id_pedidos = mysqli_real_escape_string($this->conectar, $id_pedidos);
        $nuevo_estado = mysqli_real_escape_string($this->conectar, $nuevo_estado);
        
        // Actualizar el estado del pedido
        $update_consulta = "
            UPDATE pedidos 
            SET estado = '$nuevo_estado'
            WHERE id_pedidos = $id_pedidos
        ";
        
        $ejecucion = mysqli_query($this->conectar, $update_consulta);
        
        if (!$ejecucion) {
            return false;
        }
        
        $filas_afectadas = mysqli_affected_rows($this->conectar);
        return $filas_afectadas > 0;
    }

    public function actualizarTotal($id_pedido) {
    $sql = "SELECT SUM(cantidad * precio_unitario) AS total 
            FROM detalle_pedidos 
            WHERE id_pedidos = $id_pedido";

    $resultado = mysqli_query($this->conectar, $sql);

    if ($resultado) {
        $fila = mysqli_fetch_assoc($resultado);
        $total = $fila['total'] ?? 0;

        $sqlUpdate = "UPDATE pedidos SET total = $total WHERE id_pedidos = $id_pedido";
        return mysqli_query($this->conectar, $sqlUpdate);
    }

    return false;
}
    // (Opcional) Trae los pedidos de una mesa (para mostrar en el futuro)
    public function obtenerPedidosPorMesa($id_mesa) {
        $sql = "SELECT * FROM pedidos WHERE id_mesa = $id_mesa ORDER BY fecha DESC";
        $resultado = mysqli_query($this->conectar, $sql);
        $pedidos = [];

        if ($resultado) {
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $pedidos[] = $fila;
            }
        }

        return $pedidos;
    }

    public function confirmarPedido($id_pedido) {
    $sql = "UPDATE pedidos SET estado = 'En preparación' WHERE id_pedidos = $id_pedido";
    return mysqli_query($this->conectar, $sql);
}
    
    public function obtenerPorId($id_pedido) {
        $sql = "SELECT * FROM pedidos WHERE id_pedidos = $id_pedido";
        $resultado = mysqli_query($this->conectar, $sql);

        if ($resultado && mysqli_num_rows($resultado) > 0) {
            return mysqli_fetch_assoc($resultado);
        }

        return null;
    }
    public function marcarComoEntregado($id_pedido) {
    $sql = "UPDATE pedidos SET estado = 'Entregado' WHERE id_pedidos = $id_pedido";
    return mysqli_query($this->conectar, $sql);
}

    public function actualizarEstado($id_pedido, $nuevo_estado) {
    $id_pedido = intval($id_pedido);
    $nuevo_estado = mysqli_real_escape_string($this->conectar, $nuevo_estado);

    $sql = "UPDATE pedidos SET estado = '$nuevo_estado' WHERE id_pedidos = $id_pedido";
    return mysqli_query($this->conectar, $sql);
}





 // Crea un pedido real a partir de un carrito
public function crearDesdeCarrito($id_carrito, $id_mesa) {
    $id_carrito = intval($id_carrito);
    $id_mesa = intval($id_mesa);

    // Obtener info del carrito (usuario)
    $sql_carrito = "SELECT id_usuario FROM carrito WHERE id_carrito = $id_carrito";
    $res = mysqli_query($this->conectar, $sql_carrito);
    if (!$res || mysqli_num_rows($res) === 0) return false;

    $datos = mysqli_fetch_assoc($res);
    $id_usuario = $datos['id_usuario'];

    // Obtener productos del carrito
    $sql_detalle = "SELECT id_producto, cantidad, precio_unitario FROM detalle_carrito WHERE id_carrito = $id_carrito";
    $res_detalle = mysqli_query($this->conectar, $sql_detalle);
    if (!$res_detalle || mysqli_num_rows($res_detalle) === 0) return false;

    $productos = [];
    $total = 0;
    while ($fila = mysqli_fetch_assoc($res_detalle)) {
        $productos[] = $fila;
        $total += $fila['cantidad'] * $fila['precio_unitario'];
    }

    // Verificar stock antes de crear el pedido
    require_once 'ProductoModelo.php';
    $productoModelo = new ProductoModelo();
    
    foreach ($productos as $producto) {
        if (!$productoModelo->verificarStock($producto['id_producto'], $producto['cantidad'])) {
            error_log("Error: Stock insuficiente para producto " . $producto['id_producto'] . " en cantidad " . $producto['cantidad']);
            return false;
        }
    }

    // Cambiar estado de la mesa a 'ocupada' si está libre
    $mesaModelo = new MesaModelo();
    // Obtener estado actual de la mesa
    $sql_estado = "SELECT estado FROM mesa WHERE id = $id_mesa";
    $res_estado = mysqli_query($this->conectar, $sql_estado);
    if ($res_estado && mysqli_num_rows($res_estado) > 0) {
        $fila_estado = mysqli_fetch_assoc($res_estado);
        if (strtolower($fila_estado['estado']) === 'libre') {
            $mesaModelo->actualizarEstadoMesa($id_mesa, 'ocupada');
        }
    }

    // Crear el pedido
    $estado = "En preparación";
    $comentarios = "";
    $sql_pedido = "INSERT INTO pedidos (id_usuario, id_clientes, id_mesa, estado, total, comentarios)
                   VALUES ($id_usuario, 0, $id_mesa, '$estado', $total, '$comentarios')";
    if (!mysqli_query($this->conectar, $sql_pedido)) return false;

    $id_pedido = mysqli_insert_id($this->conectar);

    // Insertar los productos en detalle_pedidos y actualizar stock
    foreach ($productos as $item) {
        $id_producto = $item['id_producto'];
        $cantidad = $item['cantidad'];
        $precio = $item['precio_unitario'];

        $sql_item = "INSERT INTO detalle_pedidos (id_pedidos, id_producto, cantidad, precio_unitario)
                      VALUES ($id_pedido, $id_producto, $cantidad, $precio)";
        if (!mysqli_query($this->conectar, $sql_item)) {
            error_log("Error al insertar detalle del pedido: " . mysqli_error($this->conectar));
            return false;
        }

        // Actualizar stock del producto
        if (!$productoModelo->actualizarStock($id_producto, $cantidad)) {
            error_log("Error al actualizar stock del producto $id_producto");
            return false;
        }
    }

    // Borrar carrito y sus detalles
    mysqli_query($this->conectar, "DELETE FROM detalle_carrito WHERE id_carrito = $id_carrito");
    mysqli_query($this->conectar, "DELETE FROM carrito WHERE id_carrito = $id_carrito");

    return $id_pedido;
}

}
?>