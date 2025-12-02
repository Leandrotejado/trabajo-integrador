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
    // Obtener todas las reservas con información del cliente
    $sql = "SELECT r.*, 
                   c.nombre as cliente_nombre,
                   c.telefono as cliente_telefono,
                   c.email as cliente_email,
                   a.nombre as artista_nombre,
                   s.nombre as servicio_nombre
            FROM reservas r
            LEFT JOIN clientes c ON r.cliente_id = c.id
            LEFT JOIN artistas a ON r.artista_id = a.id
            LEFT JOIN servicios s ON r.servicio_id = s.id
            ORDER BY r.fecha_cita DESC, r.hora_cita DESC";
    
    $reservas = query($sql);
    
    // Formatear datos para el admin
    $resultado = [];
    foreach ($reservas as $reserva) {
        $resultado[] = [
            'id' => $reserva['id'],
            'cliente_nombre' => $reserva['cliente_nombre'] ?? $reserva['cliente_nombre'] ?? 'N/A',
            'cliente_telefono' => $reserva['cliente_telefono'] ?? 'N/A',
            'cliente_email' => $reserva['cliente_email'] ?? 'N/A',
            'fecha_cita' => $reserva['fecha_cita'],
            'hora_cita' => $reserva['hora_cita'],
            'servicio_nombre' => $reserva['servicio_nombre'] ?? 'N/A',
            'estado' => $reserva['estado'] ?? 'pendiente',
            'descripcion_tatuaje' => $reserva['descripcion_tatuaje'] ?? '',
            'precio_estimado' => $reserva['precio_estimado'] ?? null
        ];
    }
    
    echo json_encode($resultado);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>

