<?php

require_once __DIR__ . '/../modelos/ModeloProductos.php';

class ControladorProductos {
    private $modeloProductos;

    public function __construct($conexion) {
        $this->modeloProductos = new ModeloProductos($conexion);
    }

    public function MostrarGestionMenu() {
        $mensaje = $_GET['mensaje'] ?? '';
        $filtro_categoria = $_GET['filtro_categoria'] ?? '';

        $platos = $this->modeloProductos->obtenerTodos($filtro_categoria);
        $categoriasUnicas = $this->modeloProductos->obtenerCategorias();

        $this->renderizarvistas('Admin/productos', ['platos' => $platos, 'mensaje' => $mensaje, 'categoriasUnicas' => $categoriasUnicas]);
    }

    public function NuevoPlato() {
        $mensaje = '';
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $nombre = trim($_POST['nombre_plato'] ?? '');
            $descripcion = trim($_POST['descripcion_plato'] ?? '');
            $precio = floatval($_POST['precio_plato'] ?? 0);
            $stock = intval($_POST['stock_plato'] ?? 0);
            $categoria = trim($_POST['categoria_plato'] ?? '');
            $img_nombre = null;

            $upload_dir = __DIR__ . '/../publico/img/';

            if (isset($_FILES['imagen_plato']) && $_FILES['imagen_plato']['error'] == UPLOAD_ERR_OK) {
                $imagen_tmp_name = $_FILES['imagen_plato']['tmp_name'];
                $nombre_original = $_FILES['imagen_plato']['name'];
                $extension = pathinfo($nombre_original, PATHINFO_EXTENSION);

                $img_nombre = uniqid('plato_') . '.' . $extension;
                $ruta_destino = $upload_dir . $img_nombre;

                if (!is_dir($upload_dir)) {
                    if (!mkdir($upload_dir, 0777, true)) {
                        $mensaje = "Error: No se pudo crear el directorio de subida: " . $upload_dir . ". Verifica los permisos del directorio padre.";
                        $img_nombre = null;
                    }
                }

                if ($img_nombre !== null && !is_writable($upload_dir)) {
                    $mensaje = "Error: El directorio de subida no tiene permisos de escritura: " . $upload_dir . ". Asegúrate de que el servidor web pueda escribir en él.";
                    $img_nombre = null;
                }

                if ($img_nombre !== null) {
                    if (!move_uploaded_file($imagen_tmp_name, $ruta_destino)) {
                        $mensaje = "Error al subir la imagen. Es posible que el archivo sea demasiado grande o haya un problema con la ruta de destino. Ruta: " . $ruta_destino;
                        $img_nombre = null;
                    }
                }
            } elseif (isset($_FILES['imagen_plato']) && $_FILES['imagen_plato']['error'] !== UPLOAD_ERR_NO_FILE) {
                $phpFileUploadErrors = array(
                    UPLOAD_ERR_INI_SIZE => 'El archivo subido excede la directiva upload_max_filesize en php.ini.',
                    UPLOAD_ERR_FORM_SIZE => 'El archivo subido excede la directiva MAX_FILE_SIZE que fue especificada en el formulario HTML.',
                    UPLOAD_ERR_PARTIAL => 'El archivo subido solo fue parcialmente subido.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Falta una carpeta temporal.',
                    UPLOAD_ERR_CANT_WRITE => 'Fallo al escribir el archivo al disco.',
                    UPLOAD_ERR_EXTENSION => 'Una extensión de PHP detuvo la subida del archivo.',
                );
                $mensaje = "Error en la subida de archivo: " . ($phpFileUploadErrors[$_FILES['imagen_plato']['error']] ?? 'Error de subida desconocido.');
                $img_nombre = null;
            }


            if (empty($nombre) || empty($descripcion) || $precio <= 0 || $stock < 0 || empty($categoria)) {
                if (!empty($mensaje)) {
                    $mensaje .= " Además, todos los campos obligatorios (nombre, descripción, precio, stock, categoría) deben ser completados y válidos.";
                } else {
                    $mensaje = "Error: Todos los campos obligatorios (nombre, descripción, precio, stock, categoría) deben ser completados y válidos.";
                }
            } else {
                if ($img_nombre !== null || !isset($_FILES['imagen_plato']) || $_FILES['imagen_plato']['error'] == UPLOAD_ERR_NO_FILE) {
                    if ($this->modeloProductos->CrearPlato($nombre, $descripcion, $precio, $stock, $categoria, $img_nombre)) {
                        $mensaje = "Plato agregado correctamente.";
                    } else {
                        if ($img_nombre !== null && file_exists($ruta_destino)) {
                            unlink($ruta_destino);
                        }
                        $mensaje = "Error: No se pudo agregar el plato a la base de datos. Verifica la conexión y la estructura de la tabla.";
                    }
                }
            }
        }
        header("Location: ../publico/index.php?accion=gestion_menu&mensaje=" . urlencode($mensaje));
        exit();
    }

    public function ObtenerPlatoParaEdicion() {
        header('Content-Type: application/json');
        $id_plato = $_GET['id_plato'] ?? null;

        if (empty($id_plato) || !is_numeric($id_plato)) {
            echo json_encode(['error' => 'ID de plato inválido.']);
            exit();
        }

        $plato = $this->modeloProductos->BuscarPlato($id_plato);

        if ($plato) {
            echo json_encode($plato);
        } else {
            echo json_encode(['error' => 'Plato no encontrado.']);
        }
        exit();
    }

    public function ActualizarPlato() {
        $mensaje = '';
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $id_plato = $_POST['id_plato'] ?? null;
            $nombre = trim($_POST['nombre_plato'] ?? '');
            $descripcion = trim($_POST['descripcion_plato'] ?? '');
            $precio = floatval($_POST['precio_plato'] ?? 0);
            $stock = intval($_POST['stock_plato'] ?? 0);
            $categoria = trim($_POST['categoria_plato'] ?? '');

            if (empty($id_plato) || !is_numeric($id_plato) || empty($nombre) || empty($descripcion) || $precio <= 0 || $stock < 0 || empty($categoria)) {
                $mensaje = "Error: Faltan datos o ID inválido para actualizar el plato.";
                header("Location: ../publico/index.php?accion=gestion_menu&mensaje=" . urlencode($mensaje));
                exit();
            }

            $plato_existente = $this->modeloProductos->BuscarPlato($id_plato);
            $imagen_anterior = $plato_existente['img'] ?? null;
            $nuevo_nombre_imagen = $imagen_anterior;

            $upload_dir = __DIR__ . '/../publico/img/';
            $imagen_subida_correctamente = false;

            if (isset($_FILES['imagen_plato']) && $_FILES['imagen_plato']['error'] == UPLOAD_ERR_OK) {
                $imagen_tmp_name = $_FILES['imagen_plato']['tmp_name'];
                $nombre_original = $_FILES['imagen_plato']['name'];
                $extension = pathinfo($nombre_original, PATHINFO_EXTENSION);

                $nuevo_nombre_imagen = uniqid('plato_') . '.' . $extension;
                $ruta_destino = $upload_dir . $nuevo_nombre_imagen;

                if (!is_dir($upload_dir)) {
                    if (!mkdir($upload_dir, 0777, true)) {
                        $mensaje .= " Error: No se pudo crear el directorio de subida: " . $upload_dir . ". Verifica permisos.";
                        $nuevo_nombre_imagen = $imagen_anterior;
                    }
                }
                
                if ($nuevo_nombre_imagen !== $imagen_anterior && $nuevo_nombre_imagen !== null) {
                    if (!is_writable($upload_dir)) {
                        $mensaje .= " Error: El directorio de subida no tiene permisos de escritura para la nueva imagen.";
                        $nuevo_nombre_imagen = $imagen_anterior;
                    } else if (move_uploaded_file($imagen_tmp_name, $ruta_destino)) {
                        $imagen_subida_correctamente = true;
                        if ($imagen_anterior && file_exists($upload_dir . $imagen_anterior)) {
                            unlink($upload_dir . $imagen_anterior);
                        }
                    } else {
                        $mensaje .= " Error al subir la nueva imagen. Posiblemente el archivo sea demasiado grande o haya un problema con la ruta.";
                        $nuevo_nombre_imagen = $imagen_anterior;
                    }
                }
            } elseif (isset($_FILES['imagen_plato']) && $_FILES['imagen_plato']['error'] !== UPLOAD_ERR_NO_FILE) {
                $phpFileUploadErrors = array(
                    UPLOAD_ERR_INI_SIZE => 'El archivo subido excede la directiva upload_max_filesize en php.ini.',
                    UPLOAD_ERR_FORM_SIZE => 'El archivo subido excede la directiva MAX_FILE_SIZE que fue especificada en el formulario HTML.',
                    UPLOAD_ERR_PARTIAL => 'El archivo subido solo fue parcialmente subido.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Falta una carpeta temporal.',
                    UPLOAD_ERR_CANT_WRITE => 'Fallo al escribir el archivo al disco.',
                    UPLOAD_ERR_EXTENSION => 'Una extensión de PHP detuvo la subida del archivo.',
                );
                $mensaje .= " Error en la subida de archivo para la actualización: " . ($phpFileUploadErrors[$_FILES['imagen_plato']['error']] ?? 'Error de subida desconocido.');
                $nuevo_nombre_imagen = $imagen_anterior;
            }

            $actualizacion_texto_exitosa = $this->modeloProductos->ActualizarPlato($id_plato, $nombre, $descripcion, $precio, $stock, $categoria);

            $actualizacion_imagen_exitosa = true;
            if ($imagen_subida_correctamente) {
                $actualizacion_imagen_exitosa = $this->modeloProductos->ActualizarImagenPlato($id_plato, $nuevo_nombre_imagen);
            }

            if ($actualizacion_texto_exitosa && $actualizacion_imagen_exitosa) {
                $mensaje = "Plato actualizado correctamente.";
            } elseif ($actualizacion_texto_exitosa && !$actualizacion_imagen_exitosa) {
                $mensaje = "Plato actualizado (texto), pero hubo un error al registrar la nueva imagen en la base de datos.";
            } else {
                $mensaje = "Error: No se pudo actualizar el plato (datos de texto).";
            }
        }
        header("Location: ../publico/index.php?accion=gestion_menu&mensaje=" . urlencode($mensaje));
        exit();
    }


    public function EliminarPlato() {
        $mensaje = '';
        $id_plato = $_GET['id_plato'] ?? $_POST['id_plato'] ?? null;

        $upload_dir = __DIR__ . '/../publico/img/';

        if (empty($id_plato) || !is_numeric($id_plato)) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'ID de plato inválido.']);
                exit();
            } else {
                $mensaje = "Error: ID de plato inválido o no proporcionado.";
            }
        } else {
            $plato = $this->modeloProductos->BuscarPlato($id_plato);
            if ($plato && !empty($plato['img'])) {
                $ruta_imagen = $upload_dir . $plato['img'];
                if (file_exists($ruta_imagen)) {
                    if (unlink($ruta_imagen)) {

                    } else {
                        error_log("Error: No se pudo eliminar la imagen del plato en el directorio: " . $ruta_imagen);
                    }
                } else {
                    error_log("Advertencia: El archivo de imagen no existe en el directorio: " . $ruta_imagen);
                }
            }

            if ($this->modeloProductos->EliminarPlato($id_plato)) {
                $mensaje = "Plato eliminado correctamente.";
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'message' => 'Plato eliminado con éxito.']);
                    exit();
                }
            } else {
                $mensaje = "Error: No se pudo eliminar el plato o plato no encontrado en la base de datos.";
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'No se pudo eliminar el plato o plato no encontrado.']);
                    exit();
                }
            }
        }
        header("Location: ../publico/index.php?accion=gestion_menu&mensaje=" . urlencode($mensaje));
        exit();
    }

    private function renderizarvistas($nombrevistas, $datos = []) {
        extract($datos);
        require_once __DIR__ . '/../vistas/Compartidas/header.php';
        require_once __DIR__ . '/../vistas/' . $nombrevistas . '.php';
        require_once __DIR__ . '/../vistas/Compartidas/footer.php';
    }
}