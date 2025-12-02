<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
session_start();

function normalizar_precio($valor) {
    if ($valor === null || $valor === '') {
        return null;
    }
    $valor = str_replace(',', '.', $valor);
    return floatval($valor);
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$overrideMethod = $_POST['_method'] ?? $_GET['_method'] ?? null;
if ($overrideMethod) {
    $method = strtoupper($overrideMethod);
}
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));

try {
    if ($method === 'GET') {
        // GET /api/disenos o /api/disenos?id=X
        $id = $_GET['id'] ?? null;
        if ($id) {
            $sql = "SELECT * FROM disenos_venta WHERE id = ? AND activo = TRUE";
            $diseno = queryOne($sql, [$id]);
            if (!$diseno) {
                http_response_code(404);
                echo json_encode(['error' => 'Diseño no encontrado']);
                exit;
            }
            echo json_encode($diseno);
        } else {
            $sql = "SELECT * FROM disenos_venta WHERE activo = TRUE ORDER BY creado_en DESC";
            $disenos = query($sql);
            echo json_encode($disenos);
        }
        
    } elseif ($method === 'POST') {
        // POST /api/disenos - Crear nuevo diseño
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!empty($_POST)) {
            $data = $_POST;
        }
        
        $titulo = $data['titulo'] ?? $data['nombre'] ?? '';
        $descripcion = $data['descripcion'] ?? null;
        $precio = normalizar_precio($data['precio'] ?? null);
        $imagen_ruta = $data['imagen_ruta'] ?? $data['imagen_url'] ?? null;
        
        // Manejar imagen subida
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/disenos/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $file = $_FILES['imagen'];
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            
            if (in_array($file['type'], $allowedTypes) && $file['size'] <= 10 * 1024 * 1024) {
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $fileName = uniqid('diseno_', true) . '.' . $extension;
                $filePath = $uploadDir . $fileName;
                
                if (move_uploaded_file($file['tmp_name'], $filePath)) {
                    $imagen_ruta = '/portafolionikavida/uploads/disenos/' . $fileName;
                }
            }
        }
        
        if (empty($titulo)) {
            http_response_code(400);
            echo json_encode(['error' => 'El título es requerido']);
            exit;
        }
        
        if ($precio === null) {
            http_response_code(400);
            echo json_encode(['error' => 'El precio es requerido']);
            exit;
        }
        
        if (empty($imagen_ruta)) {
            http_response_code(400);
            echo json_encode(['error' => 'La imagen es requerida']);
            exit;
        }
        
        $result = query(
            'INSERT INTO disenos_venta (titulo, descripcion, precio, imagen_ruta, activo) VALUES (?, ?, ?, ?, TRUE)',
            [$titulo, $descripcion, $precio, $imagen_ruta]
        );
        
        http_response_code(201);
        echo json_encode([
            'message' => 'Diseño creado exitosamente',
            'id' => $result['insert_id']
        ]);
        
    } elseif ($method === 'PUT' || ($method === 'POST' && (!empty($_POST['_method']) && $_POST['_method'] === 'PUT'))) {
        // PUT /api/disenos.php?id=X o POST con _method=PUT
        $id = $_GET['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID requerido']);
            exit;
        }
        
        // Obtener diseño actual
        $disenoActual = queryOne('SELECT * FROM disenos_venta WHERE id = ? AND activo = TRUE', [$id]);
        if (!$disenoActual) {
            http_response_code(404);
            echo json_encode(['error' => 'Diseño no encontrado']);
            exit;
        }
        
        // Para PUT con FormData, obtener datos de $_POST o del body
        $data = !empty($_POST) ? $_POST : [];
        if (empty($data)) {
            $rawInput = file_get_contents('php://input');
            parse_str($rawInput, $data);
            if (empty($data)) {
                $data = json_decode($rawInput, true) ?: [];
            }
        }
        
        // Obtener valores del formulario o mantener los actuales
        $titulo = (!empty($data['titulo']) && trim($data['titulo']) !== '') ? trim($data['titulo']) : $disenoActual['titulo'];
        $descripcion = isset($data['descripcion']) ? ($data['descripcion'] !== '' ? $data['descripcion'] : $disenoActual['descripcion']) : $disenoActual['descripcion'];
        $precio = null;
        if (isset($data['precio']) && $data['precio'] !== '') {
            $precio = normalizar_precio($data['precio']);
        } else {
            $precio = $disenoActual['precio'];
        }
        $imagen_ruta = $disenoActual['imagen_ruta'];
        
        // Manejar imagen subida en PUT también
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/disenos/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $file = $_FILES['imagen'];
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            
            if (in_array($file['type'], $allowedTypes) && $file['size'] <= 10 * 1024 * 1024) {
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $fileName = uniqid('diseno_', true) . '.' . $extension;
                $filePath = $uploadDir . $fileName;
                
                if (move_uploaded_file($file['tmp_name'], $filePath)) {
                    // Si hay una imagen anterior diferente, se podría eliminar (opcional)
                    $imagen_ruta = '/portafolionikavida/uploads/disenos/' . $fileName;
                }
            }
        }
        
        // Siempre actualizar todos los campos (excepto imagen si no se subió nueva)
        $updates = ['titulo = ?', 'descripcion = ?', 'precio = ?'];
        $params = [$titulo, $descripcion, $precio];
        
        // Solo actualizar imagen si se subió una nueva
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK && $imagen_ruta !== $disenoActual['imagen_ruta']) {
            $updates[] = 'imagen_ruta = ?';
            $params[] = $imagen_ruta;
        }
        
        $params[] = $id;
        $sql = 'UPDATE disenos_venta SET ' . implode(', ', $updates) . ' WHERE id = ?';
        query($sql, $params);
        
        echo json_encode(['message' => 'Diseño actualizado exitosamente']);
        
    } elseif ($method === 'DELETE') {
        // DELETE /api/disenos.php?id=X
        $id = $_GET['id'] ?? null;
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        $id = $id ?? $data['id'] ?? null;
        
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID requerido']);
            exit;
        }
        
        // Soft delete
        query('UPDATE disenos_venta SET activo = FALSE WHERE id = ?', [$id]);
        
        echo json_encode(['message' => 'Diseño eliminado exitosamente']);
        
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Método no permitido']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>

