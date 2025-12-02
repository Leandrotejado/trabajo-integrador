<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, PATCH, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $reserva_id = $data['reserva_id'] ?? $data['id'] ?? null;
    $estado = $data['estado'] ?? null;
    $notas = $data['notas'] ?? null;
    $nueva_fecha = $data['nueva_fecha'] ?? null;
    $nueva_hora = $data['nueva_hora'] ?? null;
    $motivo_cambio = $data['motivo_cambio'] ?? null;
    
    if (!$reserva_id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID de reserva requerido']);
        exit;
    }
    
    $updates = [];
    $params = [];
    
    // Actualizar estado si se proporciona
    if ($estado) {
        $estadosValidos = ['pendiente', 'confirmada', 'completada', 'cancelada', 'no_asistio'];
        if (!in_array($estado, $estadosValidos)) {
            http_response_code(400);
            echo json_encode(['error' => 'Estado inválido']);
            exit;
        }
        $updates[] = 'estado = ?';
        $params[] = $estado;
    }
    
    // Actualizar fecha/hora si se proporciona (cambio de horario sugerido)
    if ($nueva_fecha) {
        $updates[] = 'fecha_cita = ?';
        $params[] = $nueva_fecha;
    }
    
    if ($nueva_hora) {
        $updates[] = 'hora_cita = ?';
        $params[] = $nueva_hora;
    }
    
    // Actualizar notas
    if ($notas !== null || $motivo_cambio !== null) {
        $notaCompleta = $notas ?? '';
        if ($motivo_cambio) {
            $notaCompleta .= ($notaCompleta ? "\n" : '') . "Motivo del cambio: " . $motivo_cambio;
        }
        $updates[] = 'notas = COALESCE(CONCAT(notas, "\n", ?), ?)';
        $params[] = $notaCompleta;
        $params[] = $notaCompleta;
    }
    
    if (empty($updates)) {
        http_response_code(400);
        echo json_encode(['error' => 'No hay cambios para realizar']);
        exit;
    }
    
    $params[] = $reserva_id;
    $sql = 'UPDATE reservas SET ' . implode(', ', $updates) . ', actualizado_en = NOW() WHERE id = ?';
    query($sql, $params);
    
    echo json_encode([
        'message' => 'Reserva actualizada exitosamente',
        'reserva_id' => $reserva_id
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>

