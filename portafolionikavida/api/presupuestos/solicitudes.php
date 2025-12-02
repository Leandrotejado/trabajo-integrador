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

$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));

try {
    // GET /api/presupuestos/solicitudes.php o /api/presupuestos/solicitudes.php?id=X
    $id = $_GET['id'] ?? null;
    if ($id) {
        // Obtener una solicitud específica
        $id = intval($id);
        $sql = "SELECT sp.*, 
                       c.nombre as cliente_nombre,
                       c.email as cliente_email,
                       c.telefono as cliente_telefono,
                       a.nombre as artista_nombre
                FROM solicitudes_presupuesto sp
                LEFT JOIN clientes c ON sp.cliente_id = c.id
                LEFT JOIN artistas a ON sp.artista_id = a.id
                WHERE sp.id = ?";
        $solicitud = queryOne($sql, [$id]);
        
        if (!$solicitud) {
            http_response_code(404);
            echo json_encode(['error' => 'Solicitud no encontrada']);
            exit;
        }
        
        echo json_encode($solicitud);
    } else {
        // Listar todas las solicitudes de presupuesto
        $estado = $_GET['estado'] ?? null;
        
        $sql = "SELECT sp.*, 
                       c.nombre as cliente_nombre,
                       c.email as cliente_email,
                       c.telefono as cliente_telefono,
                       a.nombre as artista_nombre
                FROM solicitudes_presupuesto sp
                LEFT JOIN clientes c ON sp.cliente_id = c.id
                LEFT JOIN artistas a ON sp.artista_id = a.id
                WHERE 1=1";
        $params = [];
        
        if ($estado) {
            $sql .= ' AND sp.estado = ?';
            $params[] = $estado;
        }
        
        $sql .= ' ORDER BY sp.creado_en DESC';
        
        $solicitudes = query($sql, $params);
        echo json_encode($solicitudes);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>

