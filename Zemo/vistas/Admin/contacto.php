<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'admin') {
    header('Location: ../../publico/login.php');
    exit();
}
?>
<?php include __DIR__ . '/../Compartidas/header.php'; ?>

<?php if (isset($_GET['exito'])): ?>
    <div class="alerta alerta-exito">¡Mensaje enviado correctamente!</div>
<?php elseif (isset($_GET['error'])): ?>
    <div class="alerta alerta-error">
        <?php
        if ($_GET['error'] == 1) echo "Por favor, completá todos los campos correctamente.";
        else echo "No se pudo enviar el mensaje. Intenta nuevamente.";
        ?>
    </div>
<?php endif; ?>

<div class="modulo">
    <h2>Contacto</h2>
    <form action="../controladores/contacto_controlador.php" method="POST">
        <div class="form-group">
            <label for="nombre">Nombre:</label>
            <input type="text" id="nombre" name="nombre" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="mensaje">Mensaje:</label>
            <textarea id="mensaje" name="mensaje" class="form-control" rows="5" required></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Enviar</button>
    </form>
</div>

<?php include __DIR__ . '/../Compartidas/footer.php'; ?> 