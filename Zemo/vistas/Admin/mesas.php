<h2>Gestión de Mesas</h2>
<button class="boton boton-mostrar-form" id="mostrar-form-mesa">Agregar nueva Mesa</button>

<?php
if (!empty($mensaje)) {
    $tipo_alerta = strpos($mensaje, 'Error:') === 0 ? 'alerta-error' : 'alerta-exito';
    echo '<div class="alerta ' . $tipo_alerta . '">';
    echo '<span>' . htmlspecialchars($mensaje) . '</span>';
    echo '<button class="cerrar-alerta">&times;</button>';
    echo '</div>';
}
?>

<div id="contenedor-form-mesa" class="form-gestion form-oculto">
    <h3>Nueva Mesa</h3> <br>
    <form id="form-mesa" method="POST" action="../publico/index.php?accion=nueva_mesa">
        <label for="numero_mesa">Número de Mesa:</label>
        <input type="number" id="numero_mesa" name="numero_mesa" required><br>

        <label for="capacidad_mesa">Capacidad:</label>
        <input type="number" id="capacidad_mesa" name="capacidad" min="1" required><br>

        <input type="hidden" name="estado" value="libre">

        <button type="submit" class="boton">Añadir Mesa</button>
        <button type="button" class="boton" id="cancelar-mesa">Cancelar</button>
    </form>
</div>

<div id="contenedor-form-editar-mesa" class="form-gestion form-oculto">
    <h3>Editar Mesa</h3> <br>
    <form id="form-editar-mesa" method="POST" action="../publico/index.php?accion=actualizar_mesa">
        <input type="hidden" id="edit_mesa_id" name="id">

        <label for="edit_numero_mesa">Número de Mesa:</label>
        <input type="number" id="edit_numero_mesa" name="numero_mesa" required><br>

        <label for="edit_capacidad_mesa">Capacidad:</label>
        <input type="number" id="edit_capacidad_mesa" name="capacidad" min="1" required><br>

        <button type="submit" class="boton">Guardar Cambios</button>
        <button type="button" class="boton" id="cancelar-editar-mesa">Cancelar</button>
    </form>
</div>

<div class="contenedor-tarjetas">
    <?php
    if (!empty($mesas)) {
        foreach ($mesas as $mesa):
            ?>
            <div class="tarjeta-mesa">
                <div class="info-mesa">
                    <h3>Mesa <?php echo htmlspecialchars($mesa['numero_mesa']); ?></h3>
                    <p class="capacidad-mesa">Capacidad: <?php echo htmlspecialchars($mesa['capacidad']); ?></p>
                </div>
                <div class="acciones-mesa">
                    <button class="boton-editar" data-id="<?php echo htmlspecialchars($mesa['id']); ?>" data-type="mesa">Editar</button>
                    <button class="boton-eliminar" data-id="<?php echo htmlspecialchars($mesa['id']); ?>" data-type="mesa">Eliminar</button>
                </div>
            </div>
            <?php
        endforeach;
    } else {
        echo '<div class="vacio"><p>No se encontraron mesas creadas.</p></div>';
    }
    ?>
</div>