<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión - Sistema de Restaurante</title>
    <link rel="stylesheet" href="css/global.css">
    <link rel="stylesheet" href="css/login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <img src="img/logo.png" alt="Logo" style="height: 80px; margin-bottom: 5px; display: block; margin-left: auto; margin-right: auto;">
            <div style="text-align: center; font-size: 1.3em; font-weight: bold; margin-bottom: 8px; letter-spacing: 2px;">Zemo</div>
            <h2>Bienvenido</h2>
            <p>Ingresa tus credenciales para continuar</p>
        </div>

        <form id="login-form" action="index.php?accion=validar_login" method="POST"> <?php // "action" adaptado  ?>
            <div class="form-group">
                <label for="usuario">Usuario</label>
                <input type="text" id="usuario" name="usuario" placeholder="Ingrese su usuario" required>
            </div>

            <div class="form-group">
                <label for="clave">Contraseña</label>
                <div class="password-container">
                    <input type="password" id="clave" name="clave" placeholder="Ingrese su contraseña" required>
                    <span class="toggle-password">👁️</span>
                </div>
            </div>

            <button type="submit" class="login-button">Iniciar sesión</button>

            <div class="loading">
                <div class="loading-spinner"></div>
            </div>
        </form>

        <div class="error-message <?php echo isset($_SESSION['error_login']) ? 'visible' : ''; ?>">
            <?php 
            if (isset($_SESSION['error_login'])) {
                echo $_SESSION['error_login'];
                unset($_SESSION['error_login']);
            }
            ?>
        </div>
    </div>

    <script src="js/login.js"></script>
</body>
</html> 