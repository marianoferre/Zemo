<?php
header('Content-Type: application/json');
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    try {
        $stmt = $mysqli->prepare("INSERT INTO llamados_meseros (id_usuario, id_mesa, estado, tipo_llamado) VALUES (?, ?, ?, ?)");
        $estado = 1; // Activo
        $stmt->bind_param("iiis", $data['id_usuario'], $data['id_mesa'], $estado, $data['tipo_llamado']);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Llamado registrado correctamente']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Error al registrar llamado']);
        }
        $stmt->close();
        
    } catch(Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
}
?>