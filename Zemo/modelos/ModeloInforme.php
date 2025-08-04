<?php

require_once '../modelos/conexion.php';

class ModeloInforme {
    private $conectar;

    public function __construct() {
        $conexion = New Conexion();  
        $this->conectar =  $conexion-> conectar();
    }

    public function obtenerInformePorRango($fecha_inicio, $fecha_fin) {
        $fecha_inicio_conectar = mysqli_real_escape_string($this->conectar, $fecha_inicio);
        $fecha_fin_conectar = mysqli_real_escape_string($this->conectar, $fecha_fin);

        $sql = "
            SELECT
                DATE(pe.fecha) AS fecha_dia,
                m.id AS id_mesa,
                m.numero_mesa,
                pe.id_pedidos,
                pe.total AS total_pedido,
                dp.cantidad,
                dp.precio_unitario,
                p.id_producto,
                p.nombre AS nombre_producto,
                mp.descripcion AS metodo_pago
            FROM
                pedidos pe
            JOIN
                mesa m ON pe.id_mesa = m.id
            JOIN
                detalle_pedidos dp ON pe.id_pedidos = dp.id_pedidos
            JOIN
                productos p ON dp.id_producto = p.id_producto
            INNER JOIN (
                SELECT pa1.*
                FROM pagos pa1
                WHERE pa1.Estado_pago = 'Pagado'
                AND pa1.id_pago = (
                    SELECT MAX(pa2.id_pago)
                    FROM pagos pa2
                    WHERE pa2.id_pedidos = pa1.id_pedidos AND pa2.Estado_pago = 'Pagado'
                )
            ) pa ON pe.id_pedidos = pa.id_pedidos
            LEFT JOIN metodo_pago mp ON pa.id_metodo_pago = mp.id_metodo_pago
            WHERE
                DATE(pe.fecha) BETWEEN ? AND ?
            ORDER BY
                fecha_dia, m.numero_mesa, pe.fecha;
        ";

        $stmt = mysqli_prepare($this->conectar, $sql);
        if ($stmt === false) {
            error_log("Error al preparar la consulta de informe: " . mysqli_error($this->conectar));
            return [];
        }

        mysqli_stmt_bind_param($stmt, "ss", $fecha_inicio_conectar, $fecha_fin_conectar);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);

        $informe_procesado = [];

        while ($fila = mysqli_fetch_assoc($resultado)) {
            $fecha_dia = $fila['fecha_dia'];
            $id_mesa = $fila['id_mesa'];
            $id_pedidos = $fila['id_pedidos'];

            if (!isset($informe_procesado[$fecha_dia])) {
                $informe_procesado[$fecha_dia] = [
                    'mesas' => [],
                    'total_dia' => 0
                ];
            }

            if (!isset($informe_procesado[$fecha_dia]['mesas'][$id_mesa])) {
                $informe_procesado[$fecha_dia]['mesas'][$id_mesa] = [
                    'numero_mesa' => $fila['numero_mesa'],
                    'pedidos' => [],
                    'total_mesa' => 0
                ];
            }

            if (!isset($informe_procesado[$fecha_dia]['mesas'][$id_mesa]['pedidos'][$id_pedidos])) {
                $informe_procesado[$fecha_dia]['mesas'][$id_mesa]['pedidos'][$id_pedidos] = [
                    'pedido_id' => $id_pedidos,
                    'total_pedido' => (float)$fila['total_pedido'],
                    'productos' => [],
                    'metodo_pago' => $fila['metodo_pago'] ?? ''
                ];
            }

            $informe_procesado[$fecha_dia]['mesas'][$id_mesa]['pedidos'][$id_pedidos]['productos'][] = [
                'id_producto' => $fila['id_producto'],
                'nombre_producto' => $fila['nombre_producto'],
                'cantidad' => $fila['cantidad'],
                'precio_unitario' => $fila['precio_unitario']
            ];
        }

        foreach ($informe_procesado as $fecha_dia => &$dia_data) {
            foreach ($dia_data['mesas'] as $id_mesa => &$mesa_data) {
                $total_mesa_calculado = 0;
                foreach ($mesa_data['pedidos'] as $id_pedido_actual => $pedido_actual) {
                    $total_mesa_calculado += $pedido_actual['total_pedido'];
                }
                $mesa_data['total_mesa'] = $total_mesa_calculado;
                $dia_data['total_dia'] += $total_mesa_calculado;
            }
        }

        mysqli_stmt_close($stmt);
        return $informe_procesado;
    }

    public function obtenerProductoMasVendidoPorRango($fecha_inicio, $fecha_fin) {
        $sql = "
            SELECT
                p.nombre AS nombre_producto,
                SUM(dp.cantidad) AS total_vendido
            FROM
                pedidos pe
            JOIN
                detalle_pedidos dp ON pe.id_pedidos = dp.id_pedidos
            JOIN
                productos p ON dp.id_producto = p.id_producto
            WHERE
                DATE(pe.fecha) BETWEEN ? AND ?
            GROUP BY
                p.id_producto, p.nombre
            ORDER BY
                total_vendido DESC
            LIMIT 1;
        ";

        $stmt = mysqli_prepare($this->conectar, $sql);
        if ($stmt === false) {
            error_log("Error al preparar la consulta de producto más vendido: " . mysqli_error($this->conectar));
            return null;
        }

        mysqli_stmt_bind_param($stmt, "ss", $fecha_inicio, $fecha_fin);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $producto_mas_vendido = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);

        return $producto_mas_vendido;
    }

    public function obtenerProductosMasVendidosPorCategoria($fecha_inicio, $fecha_fin) {
        $sql = "
            SELECT
                p.categoria,
                p.nombre AS nombre_producto,
                SUM(dp.cantidad) AS total_vendido
            FROM
                pedidos pe
            JOIN
                detalle_pedidos dp ON pe.id_pedidos = dp.id_pedidos
            JOIN
                productos p ON dp.id_producto = p.id_producto
            WHERE
                DATE(pe.fecha) BETWEEN ? AND ? AND p.categoria != 'bebidas'
            GROUP BY
                p.categoria, p.id_producto, p.nombre
            ORDER BY
                p.categoria ASC, total_vendido DESC;
        ";

        $stmt = mysqli_prepare($this->conectar, $sql);
        if ($stmt === false) {
            error_log("Error al preparar la consulta de productos más vendidos por categoría: " . mysqli_error($this->conectar));
            return [];
        }

        mysqli_stmt_bind_param($stmt, "ss", $fecha_inicio, $fecha_fin);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);

        $mas_vendidos_por_categoria = [];
        
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $categoria = $fila['categoria'];
            if (!isset($mas_vendidos_por_categoria[$categoria])) {
                $mas_vendidos_por_categoria[$categoria] = $fila;
            }
        }
        
        mysqli_stmt_close($stmt);
        return $mas_vendidos_por_categoria;
    }
}
