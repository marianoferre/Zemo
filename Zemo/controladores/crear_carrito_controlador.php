<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../modelos/CarritoModelo.php';

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'mesero') {
    header('Location: ../publico/login.php');
    exit();
}

$id_usuario = $_SESSION['usuario']['id'];
$id_mesa = isset($_POST['id_mesa']) ? intval($_POST['id_mesa']) : null;

if (!$id_mesa) {
    die('ID de mesa no recibido');
}

// Guardamos el ID de mesa en sesión para usarlo al confirmar
$_SESSION['mesa_actual'] = $id_mesa;

$carritoModelo = new CarritoModelo();
$id_carrito = $carritoModelo->buscarOCrearCarrito($id_usuario);

if ($id_carrito) {
    header("Location: ../vistas/carrito.php?id=$id_carrito&id_mesa=$id_mesa");
    exit;
} else {
    echo "Error al crear o buscar carrito.";
}