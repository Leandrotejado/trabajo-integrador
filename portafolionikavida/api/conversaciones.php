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

$method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));

try {
    if ($method === 'GET') {
        $clienteId = $_GET['cliente_id'] ?? null;
        $artistaId = $_GET['artista_id'] ?? null;
        $estado = $_GET['estado'] ?? null;
        
        $sql = "SELECT c.*, 
                       COUNT(DISTINCT m.id) as total_mensajes,
                       SUM(CASE WHEN m.leido = FALSE AND m.enviado_por = 'cliente' THEN 1 ELSE 0 END) as mensajes_no_leidos
                FROM conversaciones c
                LEFT JOIN mensajes m ON c.id = m.conversacion_id
                WHERE 1=1";
        $params = [];
        
        if ($artistaId) {
            $sql .= ' AND c.artista_id = ?';
            $params[] = $artistaId;
        }
        if ($clienteId) {
            $sql .= ' AND c.cliente_id = ?';
            $params[] = $clienteId;
        }
        if ($estado) {
            $sql .= ' AND c.estado = ?';
            $params[] = $estado;
        }
        
        $sql .= ' GROUP BY c.id ORDER BY c.ultimo_mensaje_at DESC, c.creado_en DESC';
        
        $conversaciones = query($sql, $params);
        echo json_encode($conversaciones);
        
    } elseif ($method === 'POST' && (isset($_GET['accion']) && $_GET['accion'] === 'nueva' || (isset($path_parts[2]) && $path_parts[2] === 'nueva'))) {
        // POST /api/conversaciones/nueva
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
        
        // Reutilizar conversación abierta existente para el mismo artista+cliente si existe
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
            // Crear conversación
            $result = query(
                'INSERT INTO conversaciones (artista_id, cliente_id, cliente_nombre, cliente_email, cliente_telefono, cliente_instagram, tipo, asunto, estado) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$artista_id, $cliente_id, $cliente_nombre, $cliente_email, $cliente_telefono, $cliente_instagram, $tipo, $asunto, 'abierta']
            );
            
            $conversacionId = $result['insert_id'];
        }
        
        // Si hay primer mensaje, crearlo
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
        
    } elseif ($method === 'GET' && isset($path_parts[2]) && is_numeric($path_parts[2])) {
        // GET /api/conversaciones/{id}
        $id = intval($path_parts[2]);
        $conversacion = queryOne('SELECT * FROM conversaciones WHERE id = ?', [$id]);
        
        if (!$conversacion) {
            http_response_code(404);
            echo json_encode(['error' => 'Conversación no encontrada']);
            exit;
        }
        
        echo json_encode($conversacion);
        
    } elseif ($method === 'GET' && isset($path_parts[2]) && is_numeric($path_parts[2]) && isset($path_parts[3]) && $path_parts[3] === 'mensajes') {
        // GET /api/conversaciones/{id}/mensajes
        $id = intval($path_parts[2]);
        $mensajes = query('SELECT * FROM mensajes WHERE conversacion_id = ? ORDER BY creado_en ASC', [$id]);
        echo json_encode($mensajes);
        
    } elseif ($method === 'POST' && isset($path_parts[2]) && is_numeric($path_parts[2]) && isset($path_parts[3]) && $path_parts[3] === 'mensajes') {
        // POST /api/conversaciones/{id}/mensajes
        $id = intval($path_parts[2]);
        $data = json_decode(file_get_contents('php://input'), true);
        
        $mensaje = $data['mensaje'] ?? '';
        $enviado_por = $data['enviado_por'] ?? 'cliente';
        
        if (empty($mensaje)) {
            http_response_code(400);
            echo json_encode(['error' => 'El mensaje es requerido']);
            exit;
        }
        
        // Verificar que la conversación existe
        $conversacion = queryOne('SELECT * FROM conversaciones WHERE id = ?', [$id]);
        if (!$conversacion) {
            http_response_code(404);
            echo json_encode(['error' => 'Conversación no encontrada']);
            exit;
        }
        
        // Crear mensaje
        $result = query(
            'INSERT INTO mensajes (conversacion_id, enviado_por, mensaje) VALUES (?, ?, ?)',
            [$id, $enviado_por, $mensaje]
        );
        
        // Actualizar último mensaje
        query(
            'UPDATE conversaciones SET ultimo_mensaje_at = CURRENT_TIMESTAMP WHERE id = ?',
            [$id]
        );
        
        http_response_code(201);
        echo json_encode([
            'message' => 'Mensaje enviado exitosamente',
            'id' => $result['insert_id']
        ]);
        
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Ruta no encontrada']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>

