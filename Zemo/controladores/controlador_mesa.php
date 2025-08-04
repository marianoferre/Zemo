<?php

require_once __DIR__ . '/../modelos/ModeloMesa.php';

class ControladorMesa {
    private $modeloMesa;
    private $conexion;

    public function __construct($conexion) {
        $this->conexion = $conexion;
        $this->modeloMesa = new ModeloMesa($conexion);
    }

    public function MostrarGestionMesas() {
        $mensaje = $_GET['mensaje'] ?? '';
        $mesas = $this->modeloMesa->MostrarMesas();
        $this->renderizarvistas('Admin/mesas', ['mesas' => $mesas, 'mensaje' => $mensaje]);
    }

    public function NuevaMesa() {
        $mensaje = '';
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            // Se usa intval() para asegurar que numero_mesa sea un entero.
            $numero_mesa_str = trim($_POST['numero_mesa'] ?? '');
            $capacidad = intval($_POST['capacidad'] ?? 0); 
            $estado = trim($_POST['estado'] ?? 'libre'); 

            if (empty($numero_mesa_str) || !is_numeric($numero_mesa_str) || $capacidad <= 0) {
                $mensaje = "Error: El número de mesa y la capacidad son obligatorios y válidos.";
            } else {
                $numero_mesa = intval($numero_mesa_str); // Convertir a int después de la validación
                if ($this->modeloMesa->CrearMesa($numero_mesa, $capacidad, $estado)) {
                    $mensaje = "Mesa agregada correctamente.";
                } else {
                    $mensaje = "Error: No se pudo agregar la mesa. Puede que el número de mesa ya exista o haya un error de base de datos.";
                }
            }
        }
        header("Location: ../publico/index.php?accion=gestion_mesas&mensaje=" . urlencode($mensaje));
        exit();
    }

    public function ObtenerMesaParaEdicion() {
        header('Content-Type: application/json');
        $id_mesa = $_GET['id'] ?? null;

        if (empty($id_mesa) || !is_numeric($id_mesa)) {
            echo json_encode(['error' => 'ID de mesa inválido.']);
            exit();
        }

        $mesa = $this->modeloMesa->BuscarMesa($id_mesa);

        if ($mesa) {
            echo json_encode($mesa);
        } else {
            echo json_encode(['error' => 'Mesa no encontrada.']);
        }
        exit();
    }

    public function ActualizarMesa() {
        $mensaje = '';
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $id = $_POST['id'] ?? null;
            $numero_mesa_str = trim($_POST['numero_mesa'] ?? '');
            $capacidad = intval($_POST['capacidad'] ?? 0); 

            if (empty($id) || !is_numeric($id) || empty($numero_mesa_str) || !is_numeric($numero_mesa_str) || $capacidad <= 0) {
                $mensaje = "Error: Faltan datos o ID inválido para actualizar la mesa. Asegúrese de que el número de mesa y la capacidad sean válidos.";
            } else {
                $numero_mesa = intval($numero_mesa_str); 
                if ($this->modeloMesa->ActualizarMesa($id, $numero_mesa, $capacidad)) {
                    $mensaje = "Mesa actualizada correctamente.";
                } else {
                    $mensaje = "Error: No se pudo actualizar la mesa. Puede que el número de mesa ya exista o haya un error de base de datos.";
                }
            }
        }
        header("Location: ../publico/index.php?accion=gestion_mesas&mensaje=" . urlencode($mensaje));
        exit();
    }

    public function EliminarMesa() {
        $mensaje = '';
        $id_mesa = $_GET['id'] ?? $_POST['id'] ?? null;

        if (empty($id_mesa) || !is_numeric($id_mesa)) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'ID de mesa inválido.']);
                exit();
            } else {
                $mensaje = "Error: ID de mesa inválido o no proporcionado.";
            }
        } else {
            if ($this->modeloMesa->EliminarMesa($id_mesa)) {
                $mensaje = "Mesa eliminada correctamente.";
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'message' => 'Mesa eliminada con éxito.']);
                    exit();
                }
            } else {
                $mensaje = "Error: No se pudo eliminar la mesa o mesa no encontrada.";
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'No se pudo eliminar la mesa o mesa no encontrada.']);
                    exit();
                }
            }
        }
        header("Location: ../publico/index.php?accion=gestion_mesas&mensaje=" . urlencode($mensaje));
        exit();
    }

    private function renderizarvistas($nombrevistas, $datos = []) {
        extract($datos);
        require_once __DIR__ . '/../vistas/Compartidas/header.php';
        require_once __DIR__ . '/../vistas/' . $nombrevistas . '.php';
        require_once __DIR__ . '/../vistas/Compartidas/footer.php';
    }
}