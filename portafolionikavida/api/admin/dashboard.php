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
    // Verificar autenticación admin (por ahora simple, después mejorar)
    // TODO: Agregar verificación de sesión admin
    
    // Obtener estadísticas del mes actual
    $mesActual = date('Y-m');
    $siguienteMes = date('Y-m', strtotime('+1 month'));
    
    // Reservas del mes
    $reservasMes = query(
        "SELECT COUNT(*) as total,
                SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
                SUM(CASE WHEN estado = 'confirmada' THEN 1 ELSE 0 END) as confirmadas
         FROM reservas 
         WHERE DATE_FORMAT(fecha_cita, '%Y-%m') = ?",
        [$mesActual]
    );
    
    // Solicitudes nuevas (no presupuestadas)
    $solicitudesNuevas = query(
        "SELECT COUNT(*) as total FROM solicitudes_presupuesto WHERE estado = 'nueva'"
    );
    
    // Ingresos estimados del mes (reservas confirmadas)
    $ingresos = query(
        "SELECT COALESCE(SUM(precio_estimado), 0) as total
         FROM reservas 
         WHERE DATE_FORMAT(fecha_cita, '%Y-%m') = ? AND estado IN ('confirmada', 'completada')",
        [$mesActual]
    );
    
    // Próximas citas (7 días)
    $proximasCitas = query(
        "SELECT r.*, 
                a.nombre as artista_nombre
         FROM reservas r
         LEFT JOIN artistas a ON r.artista_id = a.id
         WHERE r.fecha_cita >= CURDATE() 
         AND r.fecha_cita <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
         AND r.estado IN ('pendiente', 'confirmada')
         ORDER BY r.fecha_cita ASC, r.hora_cita ASC
         LIMIT 20"
    );
    
    echo json_encode([
        'estadisticas' => [
            'reservas_mes' => [
                'total' => (int)($reservasMes[0]['total'] ?? 0),
                'pendientes' => (int)($reservasMes[0]['pendientes'] ?? 0),
                'confirmadas' => (int)($reservasMes[0]['confirmadas'] ?? 0)
            ],
            'solicitudes_nuevas' => (int)($solicitudesNuevas[0]['total'] ?? 0),
            'ingresos_estimados' => (float)($ingresos[0]['total'] ?? 0)
        ],
        'proximas_citas' => $proximasCitas
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>


