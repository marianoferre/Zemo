<h2>Gestión del Menú</h2>
<button class="boton boton-mostrar-form" id="mostrar-form-plato">Agregar Nuevo Plato</button>

<?php
if (!empty($mensaje)) {
    $tipo_alerta = strpos($mensaje, 'Error:') === 0 ? 'alerta-error' : 'alerta-exito';
    echo '<div class="alerta ' . $tipo_alerta . '">';
    echo '<span>' . htmlspecialchars($mensaje) . '</span>';
    echo '<button class="cerrar-alerta">&times;</button>';
    echo '</div>';
}
?>

<div id="contenedor-form-plato" class="form-gestion form-oculto">
    <h3>Nuevo Plato</h3> <br>
    <form id="form-plato" method="POST" action="../publico/index.php?accion=nuevo_plato" enctype="multipart/form-data">
        <label for="nombre_plato">Nombre:</label>
        <input type="text" id="nombre_plato" name="nombre_plato" required><br>

        <label for="descripcion_plato">Descripción:</label>
        <textarea id="descripcion_plato" name="descripcion_plato" rows="3"></textarea><br>

        <label for="precio_plato">Precio:</label>
        <input type="number" id="precio_plato" name="precio_plato" step="0.01" min="0" required><br>

        <label for="stock_plato">Stock:</label>
        <input type="number" id="stock_plato" name="stock_plato" min="0" required><br>

        <label for="categoria_plato">Categoría:</label>
        <input type="text" id="categoria_plato" name="categoria_plato" list="listaCategorias" required>
        <datalist id="listaCategorias">
        <?php
        if (!empty($categoriasUnicas)) {
            foreach ($categoriasUnicas as $cat) {
                echo '<option value="' . htmlspecialchars($cat) . '">';
            }
        }
        ?>
        </datalist><br><br>

        <label for="imagen_plato">Imagen:</label>
        <input type="file" id="imagen_plato" name="imagen_plato" accept="image/*"><br><br>

        <button type="submit" class="boton">Añadir Plato</button>
        <button type="button" class="boton" id="cancelar-plato">Cancelar</button>
    </form>
</div>

<div id="contenedor-form-editar-plato" class="form-gestion form-oculto">
    <h3>Editar Plato</h3> <br>
    <form id="form-editar-plato" method="POST" action="../publico/index.php?accion=actualizar_plato" enctype="multipart/form-data">
        <input type="hidden" id="edit_plato_id" name="id_plato">

        <label for="edit_nombre_plato">Nombre del Plato:</label>
        <input type="text" id="edit_nombre_plato" name="nombre_plato" required><br>

        <label for="edit_descripcion_plato">Descripción:</label>
        <textarea id="edit_descripcion_plato" name="descripcion_plato" rows="3"></textarea><br>

        <label for="edit_precio_plato">Precio:</label>
        <input type="number" id="edit_precio_plato" name="precio_plato" step="0.01" min="0" required><br>

        <label for="edit_stock_plato">Stock:</label>
        <input type="number" id="edit_stock_plato" name="stock_plato" min="0" required><br><br>

        <label for="edit_categoria_plato">Categoría:</label>
        <input type="text" id="edit_categoria_plato" name="categoria_plato" list="listaCategorias" required>
        <datalist id="listaCategorias">
        <?php
            if (!empty($categoriasUnicas)) {
                foreach ($categoriasUnicas as $cat) {
                    echo '<option value="' . htmlspecialchars($cat) . '">';
                }
            }
        ?>
        </datalist><br><br>

        <label for="edit_imagen_plato">Cambiar Imagen:</label>
        <input type="file" id="edit_imagen_plato" name="imagen_plato" accept="image/*"><br><br>

        <button type="submit" class="boton">Guardar Cambios</button>
        <button type="button" class="boton" id="cancelar-editar-plato">Cancelar</button>
    </form>
</div>

<div class="filtro-container" style="margin-top: 20px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
    <label for="filtro_categoria_boton">Filtrar por Categoría:</label>
    <select id="filtro_categoria_boton">
        <option value="">Todas</option>
        <?php
        if (!empty($categoriasUnicas)) {
            foreach ($categoriasUnicas as $cat) {
                $selected = (isset($_GET['filtro_categoria']) && $_GET['filtro_categoria'] == $cat) ? 'selected' : '';
                echo '<option value="' . htmlspecialchars($cat) . '" ' . $selected . '>' . htmlspecialchars($cat) . '</option>';
            }
        }
        ?>
    </select>
    <button type="button" class="boton" id="aplicar-filtro-categoria">Filtrar</button>
</div>
<br>

<div class="contenedor-tarjetas" id="productos-contenedor">
<?php
    if (!empty($platos)) {
        foreach ($platos as $p):
    ?>
        <div class='tarjeta-plato'>
            <div class='imagen-plato'>
                <img src='img/<?php echo htmlspecialchars($p['img'] ? $p['img'] : 'no_disponible.jpg'); ?>' alt='<?php echo htmlspecialchars($p['nombre']); ?>'>
            </div>
            <div class='info-plato'>
                <h3><?php echo htmlspecialchars($p['nombre']); ?></h3>
                <p class='descripcion-plato'><?php echo htmlspecialchars($p['descripcion']); ?></p>
                <p class='precio-plato'>Precio: $<?php echo number_format($p['precio'], 2, ',', '.'); ?></p>
                <p class='stock-plato'>Stock: <?php echo htmlspecialchars($p['stock']); ?></p>
                <p class='categoria-plato'>Categoría: <?php echo htmlspecialchars($p['categoria']); ?></p>
            </div>
            <div class='acciones-plato'>
                <button class='boton-editar' data-id='<?php echo htmlspecialchars($p['id_producto']); ?>' data-type='plato'>Editar</button>
                <button class='boton-eliminar' data-id='<?php echo htmlspecialchars($p['id_producto']); ?>' data-type='plato'>Eliminar</button>
            </div>
        </div>
    <?php
        endforeach;
    } else {
        echo '<div class="vacio"><p>No se encontraron platos en el menú.</p></div>';
    }
    ?>
</div>