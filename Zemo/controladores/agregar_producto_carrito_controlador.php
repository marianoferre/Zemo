<?php
session_start();
require_once '../modelos/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_carrito = intval($_POST['id_carrito']);
    $id_producto = intval($_POST['id_producto']);
    $cantidad = intval($_POST['cantidad']);

    $conexion = new Conexion();
    $db = $conexion->conectar();

    // Obtener precio del producto
    $sql_precio = "SELECT precio FROM productos WHERE id_producto = $id_producto";
    $res_precio = mysqli_query($db, $sql_precio);

    if ($res_precio && mysqli_num_rows($res_precio) > 0) {
        $precio = mysqli_fetch_assoc($res_precio)['precio'];

        // Verificar si ya existe ese producto en el carrito
        $sql_check = "SELECT cantidad FROM detalle_carrito WHERE id_carrito = $id_carrito AND id_producto = $id_producto";
        $res_check = mysqli_query($db, $sql_check);

        if ($res_check && mysqli_num_rows($res_check) > 0) {
            // Ya existe: actualizar cantidad
            $fila = mysqli_fetch_assoc($res_check);
            $nueva_cantidad = $fila['cantidad'] + $cantidad;

            $sql_update = "UPDATE detalle_carrito 
                           SET cantidad = $nueva_cantidad 
                           WHERE id_carrito = $id_carrito AND id_producto = $id_producto";
            mysqli_query($db, $sql_update);
        } else {
            // No existe: insertar nuevo producto
            $sql_insert = "INSERT INTO detalle_carrito (id_carrito, id_producto, cantidad, precio_unitario)
                           VALUES ($id_carrito, $id_producto, $cantidad, $precio)";
            mysqli_query($db, $sql_insert);
        }

        header("Location: ../vistas/carrito.php?id=$id_carrito");
        exit;
    } else {
        echo "❌ Error al obtener el precio del producto.";
    }
}