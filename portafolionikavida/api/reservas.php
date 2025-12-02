<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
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
    if ($method === 'GET' && count($path_parts) <= 3) {
        // GET /api/reservas o /api/reservas?cliente_id=X
        $clienteId = $_GET['cliente_id'] ?? null;
        $estado = $_GET['estado'] ?? null;
        $fecha = $_GET['fecha'] ?? null;
        $artista_id = $_GET['artista_id'] ?? null;
        
        $sql = "SELECT r.*, 
                       a.nombre as artista_nombre,
                       s.nombre as servicio_nombre
                FROM reservas r
                LEFT JOIN artistas a ON r.artista_id = a.id
                LEFT JOIN servicios s ON r.servicio_id = s.id
                WHERE 1=1";
        $params = [];
        $types = '';
        
        if ($estado) {
            $sql .= ' AND r.estado = ?';
            $params[] = $estado;
            $types .= 's';
        }
        if ($fecha) {
            $sql .= ' AND r.fecha_cita = ?';
            $params[] = $fecha;
            $types .= 's';
        }
        if ($artista_id) {
            $sql .= ' AND r.artista_id = ?';
            $params[] = $artista_id;
            $types .= 'i';
        }
        if ($clienteId) {
            $sql .= ' AND r.cliente_id = ?';
            $params[] = $clienteId;
            $types .= 'i';
        }
        
        $sql .= ' ORDER BY r.fecha_cita DESC, r.hora_cita DESC';
        
        $reservas = query($sql, $params);
        echo json_encode($reservas);
        
    } elseif ($method === 'POST') {
        // POST /api/reservas - Crear nueva reserva
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data) {
            $data = $_POST;
        }
        
        $artista_id = $data['artista_id'] ?? 1;
        $servicio_id = $data['servicio_id'] ?? null;
        $cliente_id = $data['cliente_id'] ?? null;
        $cliente_nombre = $data['cliente_nombre'] ?? '';
        $cliente_email = $data['cliente_email'] ?? null;
        $cliente_telefono = $data['cliente_telefono'] ?? '';
        $cliente_instagram = $data['cliente_instagram'] ?? null;
        $fecha_cita = $data['fecha_cita'] ?? '';
        $hora_cita = $data['hora_cita'] ?? '';
        $descripcion_tatuaje = $data['descripcion_tatuaje'] ?? null;
        $zona_cuerpo = $data['zona_cuerpo'] ?? null;
        $tamano_estimado = $data['tamano_estimado'] ?? null;
        $precio_estimado = $data['precio_estimado'] ?? null;
        
        // Validación más específica
        $camposFaltantes = [];
        if (empty($cliente_nombre)) $camposFaltantes[] = 'nombre del cliente';
        if (empty($cliente_telefono)) $camposFaltantes[] = 'teléfono del cliente';
        if (empty($fecha_cita)) $camposFaltantes[] = 'fecha de la cita';
        if (empty($hora_cita)) $camposFaltantes[] = 'hora de la cita';
        
        if (!empty($camposFaltantes)) {
            http_response_code(400);
            echo json_encode([
                'error' => 'Campos requeridos faltantes: ' . implode(', ', $camposFaltantes),
                'campos_faltantes' => $camposFaltantes
            ]);
            exit;
        }
        
        $result = query(
            'INSERT INTO reservas (artista_id, servicio_id, cliente_id, cliente_nombre, cliente_email, cliente_telefono, cliente_instagram, fecha_cita, hora_cita, descripcion_tatuaje, zona_cuerpo, tamano_estimado, precio_estimado, estado) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$artista_id, $servicio_id, $cliente_id, $cliente_nombre, $cliente_email, $cliente_telefono, $cliente_instagram, $fecha_cita, $hora_cita, $descripcion_tatuaje, $zona_cuerpo, $tamano_estimado, $precio_estimado, 'pendiente']
        );
        
        http_response_code(201);
        echo json_encode([
            'message' => 'Reserva creada exitosamente',
            'id' => $result['insert_id']
        ]);
        
    } elseif ($method === 'DELETE') {
        // DELETE /api/reservas.php
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['id'] ?? (isset($path_parts[3]) ? intval($path_parts[3]) : null);
        
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de reserva requerido']);
            exit;
        }
        
        query('DELETE FROM reservas WHERE id = ?', [$id]);
        
        echo json_encode(['message' => 'Reserva eliminada exitosamente']);
        
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Ruta no encontrada']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>

