<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        exit;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $solicitud_id = $data['solicitud_id'] ?? null;
    $presupuesto_final = $data['presupuesto_final'] ?? null;
    $explicacion_presupuesto = $data['respuesta'] ?? $data['explicacion_presupuesto'] ?? null;
    $estado = $data['estado'] ?? 'presupuestado';
    
    if (!$solicitud_id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID de solicitud requerido']);
        exit;
    }
    
    if ($presupuesto_final === null) {
        http_response_code(400);
        echo json_encode(['error' => 'Presupuesto requerido']);
        exit;
    }
    
    // Actualizar la solicitud con el presupuesto
    $sql = 'UPDATE solicitudes_presupuesto 
            SET presupuesto_final = ?, 
                explicacion_presupuesto = ?, 
                estado = ?,
                actualizado_en = NOW()
            WHERE id = ?';
    
    query($sql, [$presupuesto_final, $explicacion_presupuesto, $estado, $solicitud_id]);
    
    echo json_encode([
        'message' => 'Presupuesto creado exitosamente',
        'solicitud_id' => $solicitud_id
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>

