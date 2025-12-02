<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    $conversacionId = $_GET['conversacion_id'] ?? null;
    
    if (!$conversacionId) {
        http_response_code(400);
        echo json_encode(['error' => 'ID de conversación requerido']);
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Obtener mensajes
        $mensajes = query('SELECT * FROM mensajes WHERE conversacion_id = ? ORDER BY creado_en ASC', [$conversacionId]);
        echo json_encode($mensajes);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Enviar mensaje
        $data = json_decode(file_get_contents('php://input'), true);
        
        $mensaje = $data['mensaje'] ?? '';
        $enviado_por = $data['enviado_por'] ?? 'cliente';
        
        if (empty($mensaje)) {
            http_response_code(400);
            echo json_encode(['error' => 'El mensaje es requerido']);
            exit;
        }
        
        // Verificar que la conversación existe
        $conversacion = queryOne('SELECT * FROM conversaciones WHERE id = ?', [$conversacionId]);
        if (!$conversacion) {
            http_response_code(404);
            echo json_encode(['error' => 'Conversación no encontrada']);
            exit;
        }
        
        // Crear mensaje
        $result = query(
            'INSERT INTO mensajes (conversacion_id, enviado_por, mensaje) VALUES (?, ?, ?)',
            [$conversacionId, $enviado_por, $mensaje]
        );
        
        // Actualizar último mensaje
        query(
            'UPDATE conversaciones SET ultimo_mensaje_at = CURRENT_TIMESTAMP WHERE id = ?',
            [$conversacionId]
        );
        
        http_response_code(201);
        echo json_encode([
            'message' => 'Mensaje enviado exitosamente',
            'id' => $result['insert_id']
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>


