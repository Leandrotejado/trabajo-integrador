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
    } elseif (isset($_SESSION['cliente_token'])) {
        $token = $_SESSION['cliente_token'];
    } elseif (isset($_GET['token'])) {
        $token = $_GET['token'];
    }
    
    if (!$token) {
        http_response_code(401);
        echo json_encode(['error' => 'Token no proporcionado', 'valid' => false]);
        exit;
    }
    
    // Verificar token en sesión
    if (isset($_SESSION['cliente_token']) && $_SESSION['cliente_token'] === $token) {
        $clienteId = $_SESSION['cliente_id'];
        $cliente = queryOne('SELECT id, nombre, dni, email, telefono, instagram FROM clientes WHERE id = ? AND activo = TRUE', [$clienteId]);
        
        if ($cliente) {
            echo json_encode([
                'valid' => true,
                'cliente' => $cliente
            ]);
            exit;
        }
    }
    
    http_response_code(401);
    echo json_encode(['error' => 'Token inválido', 'valid' => false]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error verificando token: ' . $e->getMessage()]);
}
?>


