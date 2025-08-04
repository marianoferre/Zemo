<?php
// controladores/crear_preferencia_mp.php
header('Content-Type: application/json');

// Reemplazá esto por tu Access Token de producción
$access_token = 'TEST-2134665402655595-062216-904c6fe550ce8be739c5b1e2d384a233-1165853298';

// Recibe el total por POST
$total = isset($_POST['total']) ? floatval($_POST['total']) : 0;
if ($total <= 0) {
    echo json_encode(['success' => false, 'mensaje' => 'Total inválido']);
    exit;
}

$data = [
    "items" => [
        [
            "title" => "Pedido en Restaurante",
            "quantity" => 1,
            "unit_price" => $total
        ]
    ],
    "back_urls" => [
        "success" => "https://tusitio.com/vistas/pago_exitoso_final.php",
        "failure" => "https://tusitio.com/vistas/pedido_listo.php",
        "pending" => "https://tusitio.com/vistas/pedido_listo.php"
    ],
    "auto_return" => "approved"
];

$ch = curl_init('https://api.mercadopago.com/checkout/preferences');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $access_token
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);
if (isset($result['init_point'])) {
    echo json_encode(['success' => true, 'init_point' => $result['init_point']]);
} else {
    echo json_encode(['success' => false, 'mensaje' => 'Error al crear preferencia', 'debug' => $result]);
} 