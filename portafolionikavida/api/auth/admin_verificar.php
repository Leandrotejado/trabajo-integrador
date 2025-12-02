<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    // Obtener token del header o de la sesión
    $token = null;
    $headers = getallheaders();
    
    if (isset($headers['Authorization'])) {
        $authHeader = $headers['Authorization'];
        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = $matches[1];
        }
    } elseif (isset($_SESSION['admin_token'])) {
        $token = $_SESSION['admin_token'];
    } elseif (isset($_GET['token'])) {
        $token = $_GET['token'];
    }
    
    if (!$token) {
        http_response_code(401);
        echo json_encode(['error' => 'Token no proporcionado', 'valid' => false]);
        exit;
    }
    
    // Verificar si hay sesión activa de admin
    $adminId = $_SESSION['admin_id'] ?? null;
    
    // Si hay una sesión activa con admin_id, aceptar (el login creó la sesión)
    if ($adminId && isset($_SESSION['admin_usuario'])) {
        $admin = queryOne('SELECT id, nombre_usuario, nombre_completo, email FROM administradores WHERE id = ? AND activo = TRUE', [$adminId]);
        
        if ($admin) {
            // Sincronizar token con localStorage
            $_SESSION['admin_token'] = $token;
            echo json_encode([
                'valid' => true,
                'admin' => $admin
            ]);
            exit;
        }
    }
    
    // Si no hay sesión activa, verificar si el token coincide con algún token guardado
    $sessionToken = $_SESSION['admin_token'] ?? null;
    if ($sessionToken && $sessionToken === $token && $adminId) {
        $admin = queryOne('SELECT id, nombre_usuario, nombre_completo, email FROM administradores WHERE id = ? AND activo = TRUE', [$adminId]);
        if ($admin) {
            echo json_encode([
                'valid' => true,
                'admin' => $admin
            ]);
            exit;
        }
    }
    
    // Token inválido
    http_response_code(401);
    echo json_encode(['error' => 'Token inválido o sesión expirada', 'valid' => false]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error verificando token: ' . $e->getMessage()]);
}
?>

