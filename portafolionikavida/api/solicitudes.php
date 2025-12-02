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
    if ($method === 'GET') {
        // GET /api/solicitudes o /api/solicitudes/{id} o /api/solicitudes.php?id={id}
        // Soportar query param 'id' para entornos sin URL rewriting
        if (isset($_GET['id']) && is_numeric($_GET['id'])) {
            $id = intval($_GET['id']);
            $sql = "SELECT sp.*, a.nombre as artista_nombre
                    FROM solicitudes_presupuesto sp
                    LEFT JOIN artistas a ON sp.artista_id = a.id
                    WHERE sp.id = ?";
            $solicitud = queryOne($sql, [$id]);

            if (!$solicitud) {
                http_response_code(404);
                echo json_encode(['error' => 'Solicitud no encontrada']);
                exit;
            }

            echo json_encode($solicitud);
        } elseif (isset($path_parts[2]) && is_numeric($path_parts[2])) {
            // Obtener una solicitud específica por path (cuando hay URL rewriting)
            $id = intval($path_parts[2]);
            $sql = "SELECT sp.*, a.nombre as artista_nombre
                    FROM solicitudes_presupuesto sp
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
            // Listar todas las solicitudes
            $clienteId = $_GET['cliente_id'] ?? null;
            $estado = $_GET['estado'] ?? null;
            
            $sql = "SELECT sp.*, a.nombre as artista_nombre
                    FROM solicitudes_presupuesto sp
                    LEFT JOIN artistas a ON sp.artista_id = a.id
                    WHERE 1=1";
            $params = [];
            
            if ($clienteId) {
                $sql .= ' AND sp.cliente_id = ?';
                $params[] = $clienteId;
            }
            if ($estado) {
                $sql .= ' AND sp.estado = ?';
                $params[] = $estado;
            }
            
            $sql .= ' ORDER BY sp.creado_en DESC';
            
            $solicitudes = query($sql, $params);
            echo json_encode($solicitudes);
        }
        
    } elseif ($method === 'POST') {
        // POST /api/solicitudes - Crear nueva solicitud
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Manejar FormData o JSON
        if (!empty($_POST)) {
            $data = $_POST;
        } else {
            $data = json_decode(file_get_contents('php://input'), true);
        }
        
        $artista_id = $data['artista_id'] ?? 1;
        $cliente_id = $data['cliente_id'] ?? null;
        $cliente_nombre = $data['cliente_nombre'] ?? '';
        $cliente_email = $data['cliente_email'] ?? '';
        $cliente_telefono = $data['cliente_telefono'] ?? '';
        $cliente_instagram = $data['cliente_instagram'] ?? null;
        $tipo_servicio = $data['tipo_servicio'] ?? null;
        $descripcion_detallada = $data['descripcion_detallada'] ?? '';
        $zona_cuerpo = $data['zona_cuerpo'] ?? null;
        $tamano_estimado = $data['tamano_estimado'] ?? null;
        $referencia_imagen_url = null;
        
        // Manejar imagen subida
        if (isset($_FILES['imagen_referencia']) && $_FILES['imagen_referencia']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/referencias/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $file = $_FILES['imagen_referencia'];
            $allowedTypes = ['image/jpeg', 'image/jpg'];
            
            if (in_array($file['type'], $allowedTypes) && $file['size'] <= 5 * 1024 * 1024) {
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $fileName = uniqid('ref_', true) . '.' . $extension;
                $filePath = $uploadDir . $fileName;
                
                if (move_uploaded_file($file['tmp_name'], $filePath)) {
                    $referencia_imagen_url = '/portafolionikavida/uploads/referencias/' . $fileName;
                }
            }
        }
        $fecha_deseada = $data['fecha_deseada'] ?? null;
        $dia_semana_preferido = $data['dia_semana_preferido'] ?? null;
        $mes_preferido = $data['mes_preferido'] ?? null;
        $horarios_preferidos = $data['horarios_preferidos'] ?? null;
        
        if (empty($cliente_nombre) || empty($cliente_email) || empty($cliente_telefono) || empty($descripcion_detallada)) {
            http_response_code(400);
            echo json_encode(['error' => 'Campos requeridos faltantes']);
            exit;
        }
        
        $result = query(
            'INSERT INTO solicitudes_presupuesto (artista_id, cliente_id, cliente_nombre, cliente_email, cliente_telefono, cliente_instagram, tipo_servicio, descripcion_detallada, zona_cuerpo, tamano_estimado, referencia_imagen_url, presupuesto_estimado_cliente, fecha_deseada, dia_semana_preferido, mes_preferido, horarios_preferidos, estado) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$artista_id, $cliente_id, $cliente_nombre, $cliente_email, $cliente_telefono, $cliente_instagram, $tipo_servicio, $descripcion_detallada, $zona_cuerpo, $tamano_estimado, $referencia_imagen_url, $presupuesto_estimado_cliente, $fecha_deseada, $dia_semana_preferido, $mes_preferido, $horarios_preferidos, 'nueva']
        );
        
        http_response_code(201);
        echo json_encode([
            'message' => 'Solicitud de presupuesto creada exitosamente',
            'id' => $result['insert_id']
        ]);
        
    } elseif ($method === 'DELETE') {
        // DELETE /api/solicitudes.php
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['id'] ?? (isset($path_parts[2]) ? intval($path_parts[2]) : null);
        
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de solicitud requerido']);
            exit;
        }
        
        query('DELETE FROM solicitudes_presupuesto WHERE id = ?', [$id]);
        
        echo json_encode(['message' => 'Solicitud eliminada exitosamente']);
        
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Ruta no encontrada']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>

