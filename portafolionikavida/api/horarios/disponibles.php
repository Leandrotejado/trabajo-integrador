<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        exit;
    }

    $artistaId = isset($_GET['artista_id']) ? (int)$_GET['artista_id'] : 1;
    $fecha = $_GET['fecha'] ?? date('Y-m-d');

    // Obtener horarios ocupados (reservas pendientes/confirmadas)
    $reservas = query(
        "SELECT hora_cita 
         FROM reservas 
         WHERE artista_id = ? 
           AND fecha_cita = ? 
           AND estado IN ('pendiente', 'confirmada')",
        [$artistaId, $fecha]
    );

    $ocupados = array_map(function ($reserva) {
        return substr($reserva['hora_cita'], 0, 5);
    }, $reservas);

    $horarios = [];
    // Horario base 10:00 a 19:00 cada 60 minutos
    for ($hora = 10; $hora <= 19; $hora++) {
        $formateada = sprintf('%02d:00', $hora);
        $horarios[] = [
            'hora' => $formateada,
            'disponible' => !in_array($formateada, $ocupados, true)
        ];
    }

    echo json_encode([
        'fecha' => $fecha,
        'artista_id' => $artistaId,
        'horarios' => $horarios
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>


