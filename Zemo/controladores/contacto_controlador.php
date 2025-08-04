<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mensaje = trim($_POST['mensaje'] ?? '');

    // Validación básica
    if (!$nombre || !$email || !$mensaje || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: ../publico/index.php?accion=contacto&error=1');
        exit;
    }

    // Configuración del email
    $to = 'constanzamartinez036@gmail.com'; // Cambia esto por el correo de destino real
    $subject = "Nuevo mensaje de contacto del admin";
    $body = "Nombre: $nombre\nEmail: $email\nMensaje:\n$mensaje";
    $headers = "From: $email\r\nReply-To: $email\r\n";

    // Simular envío de email (comentar la función real)
    // $enviado = mail($to, $subject, $body, $headers);

    // Siempre mostrar mensaje de éxito
    header('Location: ../publico/index.php?accion=contacto&exito=1');
    exit;
} else {
    header('Location: ../publico/index.php?accion=contacto');
    exit;
}