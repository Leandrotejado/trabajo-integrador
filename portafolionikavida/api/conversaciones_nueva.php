<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $artista_id = $data['artista_id'] ?? 1;
    $cliente_id = $data['cliente_id'] ?? null;
    $cliente_nombre = $data['cliente_nombre'] ?? '';
    $cliente_email = $data['cliente_email'] ?? null;
    $cliente_telefono = $data['cliente_telefono'] ?? '';
    $cliente_instagram = $data['cliente_instagram'] ?? null;
    $tipo = $data['tipo'] ?? 'consulta';
    $asunto = $data['asunto'] ?? null;
    $primer_mensaje = $data['primer_mensaje'] ?? null;
    
    // Si ya existe una conversación abierta para este artista+cliente, reutilizarla
    $conversacionExistente = null;
    if ($cliente_id) {
        $conversacionExistente = queryOne(
            'SELECT * FROM conversaciones WHERE artista_id = ? AND cliente_id = ? AND estado = ? ORDER BY ultimo_mensaje_at DESC, creado_en DESC LIMIT 1',
            [$artista_id, $cliente_id, 'abierta']
        );
    }

    if ($conversacionExistente) {
        $conversacionId = $conversacionExistente['id'];
    } else {
        // Crear conversación nueva
        $result = query(
            'INSERT INTO conversaciones (artista_id, cliente_id, cliente_nombre, cliente_email, cliente_telefono, cliente_instagram, tipo, asunto, estado) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$artista_id, $cliente_id, $cliente_nombre, $cliente_email, $cliente_telefono, $cliente_instagram, $tipo, $asunto, 'abierta']
        );
        $conversacionId = $result['insert_id'];
    }
    
    // Si hay primer mensaje, crearlo (siempre se puede anexar)
    if ($primer_mensaje) {
        query(
            'INSERT INTO mensajes (conversacion_id, enviado_por, mensaje) VALUES (?, ?, ?)',
            [$conversacionId, 'cliente', $primer_mensaje]
        );

        query(
            'UPDATE conversaciones SET ultimo_mensaje_at = CURRENT_TIMESTAMP WHERE id = ?',
            [$conversacionId]
        );
    }
    
    http_response_code(201);
    echo json_encode([
        'message' => 'Conversación creada exitosamente',
        'conversacion_id' => $conversacionId
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>


