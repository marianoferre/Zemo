<h2>Ajustes del Sistema</h2>

<?php
if (isset($mensaje_password) && !empty($mensaje_password['mensaje'])) {
    $clase_alerta = ($mensaje_password['tipo'] == 'exito') ? 'alerta-exito' : 'alerta-error';
    echo '<div class="alerta ' . $clase_alerta . '"><span>' . htmlspecialchars($mensaje_password['mensaje']) . '</span><button class="cerrar-alerta">&times;</button></div>';
}
if (isset($mensaje_username) && !empty($mensaje_username['mensaje'])) {
    $clase_alerta = ($mensaje_username['tipo'] == 'exito') ? 'alerta-exito' : 'alerta-error';
    echo '<div class="alerta ' . $clase_alerta . '"><span>' . htmlspecialchars($mensaje_username['mensaje']) . '</span><button class="cerrar-alerta">&times;</button></div>';
}
if (isset($mensaje_pago) && !empty($mensaje_pago['mensaje'])) {
    $clase_alerta = ($mensaje_pago['tipo'] == 'exito') ? 'alerta-exito' : 'alerta-error';
    echo '<div class="alerta ' . $clase_alerta . '"><span>' . htmlspecialchars($mensaje_pago['mensaje']) . '</span><button class="cerrar-alerta">&times;</button></div>';
}
?>

<div class="ajustes-seccion">
    <h3>Ajustes de Perfil</h3>
    <button id="mostrar-form-perfil" class="boton boton-mostrar-form">Actualizar perfil</button>
    <div class="form-gestion form-oculto" id="contenedor-form-perfil">
        <h4>Actualizar Perfil</h4><br>
        <form action="index.php?accion=ajustes_sistema" method="post" id="form-perfil">
            <input type="hidden" name="accion_form" value="actualizar_perfil">
            <label for="new_username">Nuevo nombre de usuario: </label>
            <input type="text" id="new_username" name="new_username"><br>
            <label for="pass_actual">Contraseña actual: </label>
            <input type="password" id="pass_actual" name="pass_actual" required><br>
            <label for="new_pass">Nueva contraseña: </label>
            <input type="password" id="new_pass" name="new_pass"><br>
            <label for="confirm_pass">Confirmar nueva contraseña: </label>
            <input type="password" id="confirm_pass" name="confirm_pass"><br>
            <button type="submit" class="boton">Guardar Cambios</button>
            <button type="button" class="boton" id="cancelar-perfil" style="margin-left:10px;">Cancelar</button>
        </form>
    </div>
</div>

<div class="ajustes-seccion">
    <h3>Gestión de Métodos de Pago</h3>
    <button id="mostrar-form-agregar-metodo" class="boton boton-mostrar-form">Agregar método de pago</button>
    <div class="form-gestion form-oculto" id="contenedor-form-agregar-metodo">
        <h4>Agregar Nuevo Método de Pago</h4> <br>
        <form action="index.php?accion=ajustes_sistema" method="post" id="form-agregar-metodo">
            <input type="hidden" name="accion_form" value="agregar_metodo_pago">
            <label for="nueva_descripcion_pago">Descripción:</label>
            <input type="text" id="nueva_descripcion_pago" name="nueva_descripcion_pago" required>
            <button type="submit" class="boton">Agregar</button>
            <button type="button" class="boton" id="cancelar-agregar-metodo" style="margin-left:10px;">Cancelar</button>
        </form>
    </div>

    <button id="mostrar-form-estado-metodos" class="boton boton-mostrar-form">Estado de métodos de pago</button>
    <div class="form-gestion form-oculto" id="contenedor-form-estado-metodos">
        <h4>Estado de Métodos de Pago</h4> <br>
        <form action="index.php?accion=ajustes_sistema" method="post" id="form-estado-metodos">
            <input type="hidden" name="accion_form" value="actualizar_estado_metodos_pago">
            <div id="metodos-pago-lista">
                <?php if (empty($metodos_de_pago)): ?>
                    <p>No hay métodos de pago registrados. Agrega uno.</p>
                <?php else: ?>
                    <?php foreach ($metodos_de_pago as $metodo): ?>
                        <div class="metodo-pago-item-flex"> 
                            <label class="metodo-pago-label"> 
                                <input type="checkbox" name="metodos_habilitados[]" value="<?php echo htmlspecialchars($metodo['id_metodo_pago']); ?>" <?php echo $metodo['habilitado'] ? 'checked' : ''; ?>>
                                <?php echo htmlspecialchars($metodo['descripcion']); ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <br>
            <button type="submit" class="boton">Guardar Cambios de Estado</button>
            <button type="button" class="boton" id="cancelar-estado-metodos" style="margin-left:10px;">Cancelar</button>
        </form>
    </div>

    <button id="mostrar-form-eliminar-metodo" class="boton boton-mostrar-form boton-eliminar">Eliminar método de pago</button>
    <div class="form-gestion form-oculto" id="contenedor-form-eliminar-metodo">
        <h4>Eliminar Método de Pago</h4> <br>
        <form action="index.php?accion=ajustes_sistema" method="post" id="form-eliminar-metodo" onsubmit="return confirm('¿Está seguro de que desea eliminar el método de pago seleccionado? Esta acción es irreversible.');">
            <input type="hidden" name="accion_form" value="eliminar_metodo_pago">
            <label for="id_metodo_pago_eliminar">Seleccionar método a eliminar:</label>
            <select id="id_metodo_pago_eliminar" name="id_metodo_pago" required>
                <option value="">-- Seleccione uno --</option>
                <?php foreach ($metodos_de_pago as $metodo): ?>
                    <option value="<?php echo htmlspecialchars($metodo['id_metodo_pago']); ?>">
                        <?php echo htmlspecialchars($metodo['descripcion']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <br><br>
            <button type="submit" class="boton boton-eliminar">Eliminar Método</button>
            <button type="button" class="boton" id="cancelar-eliminar-metodo" style="margin-left:10px;">Cancelar</button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.cerrar-alerta').forEach(button => {
        button.addEventListener('click', function() {
            this.closest('.alerta').style.display = 'none';
        });
    });
});
</script>
