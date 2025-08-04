<h2>Informe de ventas</h2>

<div class="bloque-fechas">
    <form method="POST" action="index.php?accion=mostrar_informe" class="form-fechas">
        <div class="grupo-fecha">
            <label for="fecha_inicio">Fecha de Inicio:</label>
            <input type="text" class="datepicker" id="fecha_inicio" name="fecha_inicio" value="<?php echo htmlspecialchars($fecha_inicio_seleccionada ? $fecha_inicio_seleccionada : date('Y-m-d')); ?>" required>
        </div>
        <div class="grupo-fecha">
            <label for="fecha_fin">Fecha de Fin:</label>
            <input type="text" class="datepicker" id="fecha_fin" name="fecha_fin" value="<?php echo htmlspecialchars($fecha_fin_seleccionada ? $fecha_fin_seleccionada : date('Y-m-d')); ?>" required>
        </div>
        <button type="submit" class="boton-fecha">Mostrar Informe</button>
    </form>
</div>

<?php echo $error_fecha; ?>

<?php
if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($error_fecha)):
?>
    <div class="informe-resultados">
        <h3>Informe de fecha seleccionada: <?php echo htmlspecialchars(date('d/m/Y', strtotime($fecha_inicio_seleccionada))); ?> al <?php echo htmlspecialchars(date('d/m/Y', strtotime($fecha_fin_seleccionada))); ?></h3>

        <?php if (!empty($productos_mas_vendidos_por_categoria)): ?>
            <div class="info-productos-por-categoria" style="margin-bottom: 20px; padding: 15px; border: 1px solid #3498db; background-color: #e0f2f7; border-radius: 8px;">
                <h4>Productos más vendidos por categoría:</h4> <br>
                <?php foreach ($productos_mas_vendidos_por_categoria as $categoria => $producto): ?>
                    <p><strong><?php echo htmlspecialchars($categoria); ?>:</strong> <?php echo htmlspecialchars($producto['nombre_producto']); ?> (<?php echo htmlspecialchars($producto['total_vendido']); ?> unidades)</p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>


        <?php if (empty($informe_por_rango) && empty($productos_mas_vendidos_por_categoria)): ?>
            <div class="vacio"><p>No se encontraron pedidos en el rango de fechas seleccionado.</p></div>
        <?php else: ?>
            <table class="tabla-informe">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Mesa</th>
                        <th class="celda-pedido-productos">Pedido N°</th>
                        <th>Método de pago</th>
                        <th>Monto total del día</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    ksort($informe_por_rango);
                    foreach ($informe_por_rango as $fecha_dia => $dia_data):
                        $mesas_con_pedidos = array_filter($dia_data['mesas'], function($mesa) {
                            return !empty($mesa['pedidos']);
                        });
                        $rowspan_fecha = 0;
                        foreach ($mesas_con_pedidos as $mesa_data) {
                            $rowspan_fecha += count($mesa_data['pedidos']);
                        }
                        if ($rowspan_fecha === 0) {
                            echo '<tr><td colspan="5" class="vacio">No hubo pedidos este día.</td></tr>';
                            continue;
                        }
                        $primera_fila_fecha = true;
                        $primera_fila_monto_dia = true;
                        foreach ($mesas_con_pedidos as $mesa_data):
                            $mesa_numero = htmlspecialchars($mesa_data['numero_mesa']);
                            $rowspan_mesa = count($mesa_data['pedidos']);
                            $primera_fila_mesa = true;
                            foreach ($mesa_data['pedidos'] as $i => $pedido):
                                echo '<tr>';
                                // Fecha solo en la primera fila del día
                                if ($primera_fila_fecha) {
                                    echo '<td rowspan="' . $rowspan_fecha . '" class="celda-fecha-dia">' . htmlspecialchars(date('d/m/Y', strtotime($fecha_dia))) . '</td>';
                                    $primera_fila_fecha = false;
                                }
                                // Mesa solo en la primera fila de sus pedidos
                                if ($primera_fila_mesa) {
                                    echo '<td rowspan="' . $rowspan_mesa . '" class="celda-numero-mesa">' . $mesa_numero . '</td>';
                                    $primera_fila_mesa = false;
                                }
                                // Pedido N° y detalles desplegables
                                echo '<td class="celda-pedido-productos">';
                                echo '<div class="pedido-numero-expandible">';
                                echo '<span class="icono-toggle-detalle" style="cursor:pointer;" title="Ver detalles" data-toggle="detalle-' . htmlspecialchars($pedido['pedido_id']) . '"><i class="fas fa-chevron-right"></i></span> ';
                                echo '<b>Pedido #' . htmlspecialchars($pedido['pedido_id']) . '</b>';
                                echo '</div>';
                                $detalle_id = 'detalle-' . htmlspecialchars($pedido['pedido_id']);
                                echo '<div class="detalle-pedido-desplegable" id="' . $detalle_id . '" style="display:none; margin-top:6px;">';
                                echo '<ul class="lista-productos-pedido" style="list-style-type: none; padding-left: 0;">';
                                foreach ($pedido['productos'] as $item) {
                                    echo '<li>' . htmlspecialchars($item['nombre_producto']) . ' (x' . htmlspecialchars($item['cantidad']) . ') - $' . number_format($item['precio_unitario'], 2, ',', '.') . ' c/u</li>';
                                }
                                echo '</ul>';
                                echo '<div class="total-pedido">Total pedido: <b>$' . number_format($pedido['total_pedido'], 2, ',', '.') . '</b></div>';
                                echo '</div>';
                                echo '</td>';
                                // Método de pago
                                echo '<td class="celda-metodo-pago">' . htmlspecialchars($pedido['metodo_pago'] ?? '') . '</td>';
                                // Monto total del día solo en la primera fila del día, como última columna
                                if ($primera_fila_monto_dia) {
                                    echo '<td rowspan="' . $rowspan_fecha . '" class="celda-total-dia"><b>$' . number_format($dia_data['total_dia'], 2, ',', '.') . '</b></td>';
                                    $primera_fila_monto_dia = false;
                                }
                                echo '</tr>';
                            endforeach;
                        endforeach;
                    endforeach;
                    ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="total-general-label">Total General del Rango:</td>
                        <td class="total-general-valor"><strong>$<?php echo number_format($total_general_rango, 2, ',', '.'); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        <?php endif; ?>
    </div>
<?php endif; ?>
