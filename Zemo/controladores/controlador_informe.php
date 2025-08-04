<?php
require_once __DIR__ . '/../modelos/ModeloInforme.php';

class ControladorInforme {
    private $modeloInforme;
    private $db;

    public function __construct($db) {
        $this->db = $db;
        $this->modeloInforme = new ModeloInforme($this->db);
    }

    public function mostrarInforme() {
        $fecha_inicio_seleccionada = '';
        $fecha_fin_seleccionada = '';
        $error_fecha = '';
        $informe_por_rango = [];
        $total_general_rango = 0;
        $producto_mas_vendido = null;
        $productos_mas_vendidos_por_categoria = [];

        if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['fecha_inicio']) && isset($_POST['fecha_fin'])) {
            $fecha_inicio_seleccionada = $_POST['fecha_inicio'];
            $fecha_fin_seleccionada = $_POST['fecha_fin'];

            if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $fecha_inicio_seleccionada) || !preg_match("/^\d{4}-\d{2}-\d{2}$/", $fecha_fin_seleccionada)) {
                $error_fecha = '<div class="alerta alerta-error"><span>Error: Formato de fecha inválido.</span><button class="cerrar-alerta">&times;</button></div>';
            } else if (strtotime($fecha_inicio_seleccionada) > strtotime($fecha_fin_seleccionada)) {
                $error_fecha = '<div class="alerta alerta-error"><span>Error: La fecha de inicio no puede ser posterior a la fecha de fin.</span><button class="cerrar-alerta">&times;</button></div>';
            } else {
                $informe_por_rango = $this->modeloInforme->obtenerInformePorRango($fecha_inicio_seleccionada, $fecha_fin_seleccionada);
                $producto_mas_vendido = $this->modeloInforme->obtenerProductoMasVendidoPorRango($fecha_inicio_seleccionada, $fecha_fin_seleccionada);
                $productos_mas_vendidos_por_categoria = $this->modeloInforme->obtenerProductosMasVendidosPorCategoria($fecha_inicio_seleccionada, $fecha_fin_seleccionada);

                foreach ($informe_por_rango as $fecha_dia => $data_dia) {
                    $total_general_rango += $data_dia['total_dia'];
                }

                if (empty($informe_por_rango) && empty($error_fecha)) {
                    $error_fecha = '<div class="alerta alerta-info"><span>No se encontraron pedidos en el rango de fechas seleccionado.</span><button class="cerrar-alerta">&times;</button></div>';
                }
            }
        } else {
            $fecha_hoy = date('Y-m-d');
            $fecha_inicio_seleccionada = $fecha_hoy;
            $fecha_fin_seleccionada = $fecha_hoy;
            $informe_por_rango = $this->modeloInforme->obtenerInformePorRango($fecha_hoy, $fecha_hoy);
            $producto_mas_vendido = $this->modeloInforme->obtenerProductoMasVendidoPorRango($fecha_hoy, $fecha_hoy);
            $productos_mas_vendidos_por_categoria = $this->modeloInforme->obtenerProductosMasVendidosPorCategoria($fecha_hoy, $fecha_hoy);

            foreach ($informe_por_rango as $fecha_dia => $data_dia) {
                $total_general_rango += $data_dia['total_dia'];
            }
        }

        $datos_para_vista = [
            'fecha_inicio_seleccionada' => $fecha_inicio_seleccionada,
            'fecha_fin_seleccionada' => $fecha_fin_seleccionada,
            'error_fecha' => $error_fecha,
            'informe_por_rango' => $informe_por_rango,
            'total_general_rango' => $total_general_rango,
            'producto_mas_vendido' => $producto_mas_vendido,
            'productos_mas_vendidos_por_categoria' => $productos_mas_vendidos_por_categoria 
        ];

        require_once __DIR__ . '/../vistas/Compartidas/header.php';
        require_once __DIR__ . '/../vistas/Admin/informes.php';
        require_once __DIR__ . '/../vistas/Compartidas/footer.php';
    }
}
