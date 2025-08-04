<?php

require_once '../modelos/conexion.php';

class ModeloAjustes {
    private $conectar;

    public function __construct() {
        $conexion = New Conexion();  
        $this->conectar =  $conexion-> conectar();
    }

    public function cambiarContrasena($idUsuario, $currentPassword, $newPassword) {
        $stmt = mysqli_prepare($this->conectar, "SELECT clave FROM usuario WHERE id_usuario = ?");
        if (!$stmt) {
            return ['tipo' => 'error', 'mensaje' => 'Error al preparar la consulta de usuario: ' . mysqli_error($this->conectar)];
        }
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuario = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);

        if (!$usuario) {
            return ['tipo' => 'error', 'mensaje' => 'Usuario no encontrado para cambio de contraseña.'];
        }

        if (password_verify($currentPassword, $usuario['clave'])) {
            $hashedNewPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt_update = mysqli_prepare($this->conectar, "UPDATE usuario SET clave = ? WHERE id_usuario = ?");
            if (!$stmt_update) {
                return ['tipo' => 'error', 'mensaje' => 'Error al preparar la actualización de contraseña: ' . mysqli_error($this->conectar)];
            }
            mysqli_stmt_bind_param($stmt_update, "si", $hashedNewPassword, $idUsuario);
            mysqli_stmt_execute($stmt_update);
            mysqli_stmt_close($stmt_update);

            if (mysqli_affected_rows($this->conectar) > 0) {
                return ['tipo' => 'exito', 'mensaje' => 'Contraseña actualizada correctamente.'];
            } else {
                return ['tipo' => 'exito', 'mensaje' => 'La contraseña es la misma o no se requería actualización.'];
            }

        } else {
            return ['tipo' => 'error', 'mensaje' => 'La contraseña actual es incorrecta.'];
        }
    }

    public function cambiarNombreUsuario($idUsuario, $nuevoNombreUsuario, $password) {
        $stmt = mysqli_prepare($this->conectar, "SELECT id_usuario, nombre, clave FROM usuario WHERE id_usuario = ?");
        if (!$stmt) {
            return ['tipo' => 'error', 'mensaje' => 'Error al preparar la consulta de usuario: ' . mysqli_error($this->conectar)];
        }
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuario = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);

        if (!$usuario) {
            return ['tipo' => 'error', 'mensaje' => 'Usuario no encontrado para cambio de nombre.'];
        }

        if (!password_verify($password, $usuario['clave'])) {
            return ['tipo' => 'error', 'mensaje' => 'Contraseña incorrecta para confirmar el cambio de nombre de usuario.'];
        }

        $stmt_check = mysqli_prepare($this->conectar, "SELECT id_usuario FROM usuario WHERE nombre = ? AND id_usuario != ?");
        if (!$stmt_check) {
            return ['tipo' => 'error', 'mensaje' => 'Error al verificar disponibilidad de nombre de usuario: ' . mysqli_error($this->conectar)];
        }
        mysqli_stmt_bind_param($stmt_check, "si", $nuevoNombreUsuario, $usuario['id_usuario']);
        mysqli_stmt_execute($stmt_check);
        $resultado_check = mysqli_stmt_get_result($stmt_check);
        if (mysqli_fetch_assoc($resultado_check)) {
            mysqli_stmt_close($stmt_check);
            return ['tipo' => 'error', 'mensaje' => 'El nuevo nombre de usuario ya está en uso.'];
        }
        mysqli_stmt_close($stmt_check);

        $stmt_update = mysqli_prepare($this->conectar, "UPDATE usuario SET nombre = ? WHERE id_usuario = ?");
        if (!$stmt_update) {
            return ['tipo' => 'error', 'mensaje' => 'Error al preparar la actualización del nombre de usuario: ' . mysqli_error($this->conectar)];
        }
        mysqli_stmt_bind_param($stmt_update, "si", $nuevoNombreUsuario, $usuario['id_usuario']);
        mysqli_stmt_execute($stmt_update);
        mysqli_stmt_close($stmt_update);

        if (mysqli_affected_rows($this->conectar) > 0) {
            return ['tipo' => 'exito', 'mensaje' => 'Nombre de usuario actualizado correctamente a ' . htmlspecialchars($nuevoNombreUsuario) . '.'];
        } else {
            return ['tipo' => 'exito', 'mensaje' => 'El nombre de usuario no ha cambiado.'];
        }
    }

    public function ObtenerMetodosDePago() {
        $metodos = [];
        $query = "SELECT id_metodo_pago, descripcion, habilitado FROM metodo_pago ORDER BY descripcion ASC";
        $resultado = mysqli_query($this->conectar, $query);

        if ($resultado) {
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $metodos[] = $fila;
            }
            mysqli_free_result($resultado);
        } else {
            error_log("Error al obtener métodos de pago: " . mysqli_error($this->conectar));
        }
        return $metodos;
    }

    public function AgregarMetodoDePago($descripcion) {
        $descripcion = trim($descripcion);
        if (empty($descripcion)) {
            return ['tipo' => 'error', 'mensaje' => 'La descripción del método de pago no puede estar vacía.'];
        }
        $stmt_check = mysqli_prepare($this->conectar, "SELECT id_metodo_pago FROM metodo_pago WHERE descripcion = ?");
        if (!$stmt_check) {
            return ['tipo' => 'error', 'mensaje' => 'Error al preparar la verificación del método de pago: ' . mysqli_error($this->conectar)];
        }
        mysqli_stmt_bind_param($stmt_check, "s", $descripcion);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            mysqli_stmt_close($stmt_check);
            return ['tipo' => 'error', 'mensaje' => 'El método de pago "' . htmlspecialchars($descripcion) . '" ya existe.'];
        }
        mysqli_stmt_close($stmt_check);

        $stmt_insert = mysqli_prepare($this->conectar, "INSERT INTO metodo_pago (descripcion, habilitado) VALUES (?, 1)");
        if (!$stmt_insert) {
            return ['tipo' => 'error', 'mensaje' => 'Error al preparar la inserción del método de pago: ' . mysqli_error($this->conectar)];
        }
        mysqli_stmt_bind_param($stmt_insert, "s", $descripcion);

        if (mysqli_stmt_execute($stmt_insert)) {
            mysqli_stmt_close($stmt_insert);
            return ['tipo' => 'exito', 'mensaje' => 'Método de pago "' . htmlspecialchars($descripcion) . '" agregado correctamente.'];
        } else {
            $error_message = mysqli_stmt_error($stmt_insert);
            mysqli_stmt_close($stmt_insert);
            return ['tipo' => 'error', 'mensaje' => 'Error al agregar el método de pago: ' . htmlspecialchars($error_message)];
        }
    }

    public function ActualizarEstado($metodos_habilitados) {
        $query_deshabilitar_todos = "UPDATE metodo_pago SET habilitado = 0";
        if (!mysqli_query($this->conectar, $query_deshabilitar_todos)) {
            return ['tipo' => 'error', 'mensaje' => 'Error al deshabilitar métodos de pago existentes: ' . mysqli_error($this->conectar)];
        }

        if (!empty($metodos_habilitados) && is_array($metodos_habilitados)) {
            $ids_sanitizados = array_map('intval', $metodos_habilitados);
            $ids_placeholders = implode(',', array_fill(0, count($ids_sanitizados), '?'));

            $query_habilitar_seleccionados = "UPDATE metodo_pago SET habilitado = 1 WHERE id_metodo_pago IN ($ids_placeholders)";
            $stmt_habilitar = mysqli_prepare($this->conectar, $query_habilitar_seleccionados);
            if (!$stmt_habilitar) {
                return ['tipo' => 'error', 'mensaje' => 'Error al preparar la actualización de métodos de pago: ' . mysqli_error($this->conectar)];
            }

            $types = str_repeat('i', count($ids_sanitizados));
            mysqli_stmt_bind_param($stmt_habilitar, $types, ...$ids_sanitizados);

            if (mysqli_stmt_execute($stmt_habilitar)) {
                mysqli_stmt_close($stmt_habilitar);
                return ['tipo' => 'exito', 'mensaje' => 'Estado de métodos de pago actualizado correctamente.'];
            } else {
                $error_message = mysqli_stmt_error($stmt_habilitar);
                mysqli_stmt_close($stmt_habilitar);
                return ['tipo' => 'error', 'mensaje' => 'Error al habilitar métodos de pago seleccionados: ' . htmlspecialchars($error_message)];
            }
        } else {
            return ['tipo' => 'exito', 'mensaje' => 'Todos los métodos de pago han sido deshabilitados.'];
        }
    }

    public function EliminarMetodoDePago($idMetodoPago) {
        if (!is_numeric($idMetodoPago) || $idMetodoPago <= 0) {
            return ['tipo' => 'error', 'mensaje' => 'ID de método de pago inválido.'];
        }

        $stmt = mysqli_prepare($this->conectar, "DELETE FROM metodo_pago WHERE id_metodo_pago = ?");
        if (!$stmt) {
            return ['tipo' => 'error', 'mensaje' => 'Error al preparar la eliminación del método de pago: ' . mysqli_error($this->conectar)];
        }

        mysqli_stmt_bind_param($stmt, "i", $idMetodoPago);

        if (mysqli_stmt_execute($stmt)) {
            if (mysqli_stmt_affected_rows($stmt) > 0) {
                mysqli_stmt_close($stmt);
                return ['tipo' => 'exito', 'mensaje' => 'Método de pago eliminado correctamente.'];
            } else {
                mysqli_stmt_close($stmt);
                return ['tipo' => 'error', 'mensaje' => 'No se encontró el método de pago con el ID proporcionado o ya fue eliminado.'];
            }
        } else {
            $error_message = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            return ['tipo' => 'error', 'mensaje' => 'Error al eliminar el método de pago: ' . htmlspecialchars($error_message)];
        }
    }

}
