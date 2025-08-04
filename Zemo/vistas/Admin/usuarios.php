<h2>Gestión de Usuarios</h2>
<button class="boton boton-mostrar-form" id="mostrar-form-usuario">Agregar nuevo Usuario</button>

<?php
if (!empty($mensaje)) {
    $tipo_alerta = strpos($mensaje, 'Error:') === 0 ? 'alerta-error' : 'alerta-exito';
    echo '<div class="alerta ' . $tipo_alerta . '">';
    echo '<span>' . htmlspecialchars($mensaje) . '</span>';
    echo '<button class="cerrar-alerta">&times;</button>';
    echo '</div>';
}
?>

<div id="contenedor-form-usuario" class="form-gestion form-oculto">
    <h3>Nuevo Usuario</h3> <br>
    <form id="form-usuario" method="POST" action="../publico/index.php?accion=nuevo_usuario">
        <input type="hidden" name="sub_accion" value="crear_usuario">

        <label for="nombre_usuario">Nombre de Usuario:</label>
        <input type="text" id="nombre_usuario" name="nombre_usuario" required><br>

        <label for="clave_usuario">Contraseña:</label>
        <input type="password" id="clave_usuario" name="clave_usuario" required><br>

        <label for="rol_usuario">Rol:</label>
        <select id="rol_usuario" name="rol_usuario" required>
            <option value="">Seleccione un rol</option>
            <option value="admin">Administrador</option>
            <option value="cajero">Cajero</option>
            <option value="mesero">Mesero</option>
        </select><br><br>

        <button type="submit" class="boton">Añadir Usuario</button>
        <button type="button" class="boton" id="cancelar-usuario">Cancelar</button>
    </form>
</div>

<div id="contenedor-form-editar-usuario" class="form-gestion form-oculto">
    <h3>Editar Usuario</h3> <br>
    <form id="form-editar-usuario" method="POST" action="../publico/index.php?accion=actualizar_usuario">
        <input type="hidden" id="edit_usuario_id" name="id_usuario">
        <input type="hidden" name="sub_accion" value="editar_usuario">

        <label for="edit_nombre_usuario">Nuevo nombre de Usuario:</label>
        <input type="text" id="edit_nombre_usuario" name="nombre_usuario" required><br>

        <label for="edit_rol_usuario">Rol:</label>
        <select id="edit_rol_usuario" name="rol_usuario" required>
            <option value="admin">Administrador</option>
            <option value="cajero">Cajero</option>
            <option value="mesero">Mesero</option>
        </select><br><br>

        <button type="submit" class="boton">Guardar Cambios</button>
        <button type="button" class="boton" id="cancelar-editar-usuario">Cancelar</button>
    </form>
</div>

<div class="filtro-container" style="margin-top: 20px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
    <select id="filtro_rol_boton">
        <option value="">Todos</option>
        <option value="admin" <?php echo (isset($_GET['filtro_rol']) && $_GET['filtro_rol'] == 'admin') ? 'selected' : ''; ?>>Administrador</option>
        <option value="cajero" <?php echo (isset($_GET['filtro_rol']) && $_GET['filtro_rol'] == 'cajero') ? 'selected' : ''; ?>>Cajero</option>
        <option value="mesero" <?php echo (isset($_GET['filtro_rol']) && $_GET['filtro_rol'] == 'mesero') ? 'selected' : ''; ?>>Mesero</option>
    </select>
    <button type="button" class="boton" id="aplicar-filtro-rol">Filtrar</button>
</div>
<br>

<table>
    <thead>
        <tr>
            <th>Usuario</th>
            <th>Rol</th>
            <th>Fecha de alta</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php
        if (!empty($usuarios)) {
            foreach ($usuarios as $fila):
        ?>
            <tr>
                <td><?php echo htmlspecialchars($fila['nombre']); ?></td>
                <td><?php echo htmlspecialchars($fila['rol']); ?></td>
                <td><?php echo date("d/m/Y", strtotime($fila['fecha_alta'])); ?></td>
                <td class="acciones-columna">
                    <button class="boton-editar" data-id="<?php echo htmlspecialchars($fila['id_usuario']); ?>" data-type="usuario">Editar</button>
                    <button class="boton-eliminar" data-id="<?php echo htmlspecialchars($fila['id_usuario']); ?>" data-type="usuario">Eliminar</button>
                </td>
            </tr>
        <?php
            endforeach;
        } else {
        ?>
            <tr>
                <td colspan="4"> <div class="vacio"> <p> No se encontraron usuarios para mostrar.</p></div></td>
            </tr>
        <?php
        }
        ?>
    </tbody>
</table>