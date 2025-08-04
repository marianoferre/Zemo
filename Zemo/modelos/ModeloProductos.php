<?php

require_once 'conexion.php';

class ModeloProductos {
    private $conectar;

    // El constructor ahora acepta una instancia de conexión existente.
    public function __construct($conexion_existente) {
        $this->conectar = $conexion_existente;
    }

    public function obtenerTodos($filtro_categoria = '') {
        $platos = [];
        $query = "SELECT id_producto, nombre, descripcion, precio, stock, img, categoria FROM productos";

        if (!empty($filtro_categoria)) {
            $stmt = mysqli_prepare($this->conectar, $query . " WHERE categoria = ? ORDER BY nombre ASC");
            if ($stmt === false) {
                error_log("Error al preparar MostrarPlatos con filtro en ModeloProductos: " . mysqli_error($this->conectar));
                return [];
            }
            mysqli_stmt_bind_param($stmt, "s", $filtro_categoria);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $result = mysqli_query($this->conectar, $query . " ORDER BY nombre ASC");
        }

        if ($result) {
            while ($fila = mysqli_fetch_assoc($result)) {
                $platos[] = $fila;
            }
            mysqli_free_result($result);
        } else {
            error_log("Error al obtener platos en ModeloProductos: " . mysqli_error($this->conectar));
        }
        return $platos;
    }

    public function CrearPlato($nombre, $descripcion, $precio, $stock, $categoria, $img) {
        $stmt = mysqli_prepare($this->conectar, "INSERT INTO productos (nombre, descripcion, precio, stock, categoria, img) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt === false) {
            error_log("Error al preparar CrearPlato en ModeloProductos: " . mysqli_error($this->conectar));
            return false;
        }
        mysqli_stmt_bind_param($stmt, "ssdiss", $nombre, $descripcion, $precio, $stock, $categoria, $img);
        $success = mysqli_stmt_execute($stmt);
        if (!$success) {
            error_log("Error al ejecutar CrearPlato en ModeloProductos: " . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
        return $success;
    }

    public function BuscarPlato($id) {
        $stmt = mysqli_prepare($this->conectar, "SELECT id_producto, nombre, descripcion, precio, stock, img, categoria FROM productos WHERE id_producto = ?");
        if ($stmt === false) {
            error_log("Error al preparar BuscarPlato en ModeloProductos: " . mysqli_error($this->conectar));
            return null;
        }
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $plato = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);
        return $plato;
    }

    public function ActualizarPlato($id_producto, $nombre, $descripcion, $precio, $stock, $categoria) {
        $stmt = mysqli_prepare($this->conectar, "UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, stock = ?, categoria = ? WHERE id_producto = ?");
        if ($stmt === false) {
            error_log("Error al preparar ActualizarPlato en ModeloProductos: " . mysqli_error($this->conectar));
            return false;
        }
        // ¡CAMBIO AQUÍ! La cadena de tipos ahora es "ssdisi" (6 caracteres para 6 variables)
        mysqli_stmt_bind_param($stmt, "ssdisi", $nombre, $descripcion, $precio, $stock, $categoria, $id_producto);
        $success = mysqli_stmt_execute($stmt);
        if (!$success) {
            error_log("Error al ejecutar ActualizarPlato en ModeloProductos: " . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
        return $success;
    }

    public function ActualizarImagenPlato($id_producto, $img) {
        $stmt = mysqli_prepare($this->conectar, "UPDATE productos SET img = ? WHERE id_producto = ?");
        if ($stmt === false) {
            error_log("Error al preparar ActualizarImagenPlato en ModeloProductos: " . mysqli_error($this->conectar));
            return false;
        }
        mysqli_stmt_bind_param($stmt, "si", $img, $id_producto);
        $success = mysqli_stmt_execute($stmt);
        if (!$success) {
            error_log("Error al ejecutar ActualizarImagenPlato en ModeloProductos: " . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
        return $success;
    }

    public function EliminarPlato($id_producto) {
        $stmt = mysqli_prepare($this->conectar, "DELETE FROM productos WHERE id_producto = ?");
        if ($stmt === false) {
            error_log("Error al preparar EliminarPlato en ModeloProductos: " . mysqli_error($this->conectar));
            return false;
        }
        mysqli_stmt_bind_param($stmt, "i", $id_producto);
        $success = mysqli_stmt_execute($stmt);
        if (!$success) {
            error_log("Error al ejecutar EliminarPlato en ModeloProductos: " . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            return false;
        }
        $filas_afectadas = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        return $filas_afectadas > 0;
    }

    public function obtenerCategorias() {
        $categorias = [];
        $query = "SELECT DISTINCT categoria FROM productos ORDER BY categoria ASC";
        $result = mysqli_query($this->conectar, $query);
        if ($result) {
            while ($fila = mysqli_fetch_assoc($result)) {
                $categorias[] = $fila['categoria'];
            }
            mysqli_free_result($result);
        } else {
            error_log("Error al obtener categorías únicas en ModeloProductos: " . mysqli_error($this->conectar));
        }
        return $categorias;
    }
}