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
    // Obtener todas las solicitudes con información del cliente
    $sql = "SELECT sp.*, 
                   c.nombre as cliente_nombre,
                   c.telefono as cliente_telefono,
                   c.email as cliente_email,
                   a.nombre as artista_nombre
            FROM solicitudes_presupuesto sp
            LEFT JOIN clientes c ON sp.cliente_id = c.id
            LEFT JOIN artistas a ON sp.artista_id = a.id
            ORDER BY sp.creado_en DESC";
    
    $solicitudes = query($sql);
    
    // Formatear datos para el admin
    $resultado = [];
    foreach ($solicitudes as $solicitud) {
        $resultado[] = [
            'id' => $solicitud['id'],
            'cliente_nombre' => $solicitud['cliente_nombre'] ?? $solicitud['cliente_nombre'] ?? 'N/A',
            'cliente_telefono' => $solicitud['cliente_telefono'] ?? $solicitud['cliente_telefono'] ?? 'N/A',
            'cliente_email' => $solicitud['cliente_email'] ?? $solicitud['cliente_email'] ?? 'N/A',
            'tipo_servicio' => $solicitud['tipo_servicio'] ?? 'N/A',
            'estado' => $solicitud['estado'] ?? 'nueva',
            'creado_en' => $solicitud['creado_en'],
            'descripcion_detallada' => $solicitud['descripcion_detallada'] ?? '',
            'presupuesto_final' => $solicitud['presupuesto_final'] ?? null,
            'explicacion_presupuesto' => $solicitud['explicacion_presupuesto'] ?? null
        ];
    }
    
    echo json_encode($resultado);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>

