<?php
// Define el encabezado para asegurar que la respuesta sea JSON.
header('Content-Type: application/json');

// Incluye la clase de conexión a la base de datos y el modelo de productos.
// Asegúrate de que las rutas sean correctas desde la ubicación de este archivo.
require_once '../modelos/conexion.php';
require_once '../modelos/ModeloProductos.php';

$db_conexion = null; // Inicializar la conexión a null para manejarla en el finally

try {
    // 1. Obtener la conexión a la base de datos.
    $conexion_obj = new Conexion();
    $db_conexion = $conexion_obj->conectar();

    // Verificar si la conexión fue exitosa.
    if (!$db_conexion) {
        throw new Exception("No se pudo establecer conexión con la base de datos.");
    }

    // 2. Instanciar el ModeloProductos pasándole la conexión activa.
    $modeloProductos = new ModeloProductos($db_conexion);

    // Maneja las solicitudes GET
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Si se recibe un ID de producto específico
        if (isset($_GET['id'])) {
            $id_producto = intval($_GET['id']);
            if ($id_producto > 0) {
                $producto = $modeloProductos->BuscarPlato($id_producto); // Asumiendo que tienes este método en tu ModeloProductos
                if ($producto) {
                    echo json_encode($producto);
                } else {
                    http_response_code(404); // Not Found
                    echo json_encode(['error' => 'Producto no encontrado']);
                }
            } else {
                http_response_code(400); // Bad Request
                echo json_encode(['error' => 'ID de producto inválido']);
            }
        } else if (isset($_GET['categoria'])) {
            // Si se recibe una categoría para filtrar
            $categoria = $_GET['categoria'];
            $productos = $modeloProductos->obtenerTodos($categoria); // El método ya maneja el filtro
            echo json_encode($productos);
        } else {
            // Si no se especifica ID ni categoría, obtener todos los productos
            $productos = $modeloProductos->obtenerTodos(); // Llama sin filtro para obtener todos
            echo json_encode($productos);
        }
    } else {
        // Método HTTP no permitido para esta API
        http_response_code(405); // Method Not Allowed
        echo json_encode(['error' => 'Método no permitido']);
    }

} catch (Exception $e) {
    // Captura cualquier excepción y devuelve un error JSON
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => 'Error interno del servidor: ' . $e->getMessage()]);
} finally {
    // Asegurarse de cerrar la conexión a la base de datos si se abrió
    if ($db_conexion && is_object($db_conexion) && method_exists($db_conexion, 'close')) {
        $db_conexion->close();
    }
}
?>
