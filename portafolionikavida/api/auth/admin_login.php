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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Función para crear la tabla si no existe
function crearTablaAdministradoresSiNoExiste() {
    try {
        $conn = getConnection();
        
        // Verificar si existe
        $result = $conn->query("SHOW TABLES LIKE 'administradores'");
        if ($result->num_rows > 0) {
            $conn->close();
            return true; // Ya existe
        }
        
        // Crear la tabla
        $sql = "CREATE TABLE administradores (
            id INT PRIMARY KEY AUTO_INCREMENT,
            nombre_usuario VARCHAR(100) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            nombre_completo VARCHAR(100),
            email VARCHAR(255),
            activo BOOLEAN DEFAULT TRUE,
            ultimo_acceso TIMESTAMP NULL,
            creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_usuario (nombre_usuario)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        if ($conn->query($sql)) {
            $conn->close();
            return true;
        } else {
            throw new Exception($conn->error);
        }
    } catch (Exception $e) {
        if (isset($conn)) $conn->close();
        return false;
    }
}

try {
    // Verificar y crear tabla si no existe
    crearTablaAdministradoresSiNoExiste();
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        $data = $_POST;
    }
    
    $usuario = trim($data['usuario'] ?? '');
    $password = $data['password'] ?? '';
    
    if (empty($usuario) || empty($password)) {
        http_response_code(400);
        echo json_encode(['error' => 'Usuario y contraseña son requeridos']);
        exit;
    }
    
    // Buscar administrador
    $admin = queryOne('SELECT * FROM administradores WHERE nombre_usuario = ? AND activo = TRUE', [$usuario]);
    
    if (!$admin) {
        // Debug: verificar qué usuarios existen
        $todos = query('SELECT nombre_usuario, activo FROM administradores');
        
        http_response_code(401);
        echo json_encode([
            'error' => 'Usuario o contraseña incorrectos',
            'debug' => 'Usuarios disponibles: ' . json_encode($todos),
            'usuario_buscado' => $usuario
        ]);
        exit;
    }
    
    // Verificar contraseña
    if (!password_verify($password, $admin['password_hash'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Usuario o contraseña incorrectos']);
        exit;
    }
    
    // Actualizar último acceso
    query('UPDATE administradores SET ultimo_acceso = CURRENT_TIMESTAMP WHERE id = ?', [$admin['id']]);
    
    // Generar token
    $token = bin2hex(random_bytes(32));
    
    // Guardar en sesión
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_token'] = $token;
    $_SESSION['admin_usuario'] = $admin['nombre_usuario'];
    
    echo json_encode([
        'message' => 'Login exitoso',
        'token' => $token,
        'admin' => [
            'id' => $admin['id'],
            'nombre_usuario' => $admin['nombre_usuario'],
            'nombre_completo' => $admin['nombre_completo'],
            'email' => $admin['email']
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor: ' . $e->getMessage()]);
}
?>

