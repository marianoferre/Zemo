<?php
class Conexion {
  private $hostname = "localhost";
  private $username = "root";
  private $password = "";
  private $database = "hamburguesas1";
  public function conectar() {
    $conexion = new mysqli($this->hostname, $this->username, $this->password, $this->database);

    if ($conexion->connect_error) {
      die("Error de conexión: " . $conexion->connect_error);
    }

    return $conexion;
  }
}