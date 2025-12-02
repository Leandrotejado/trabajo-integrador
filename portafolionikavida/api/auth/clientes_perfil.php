<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Verificar autenticación
$clienteId = $_SESSION['cliente_id'] ?? null;

if (!$clienteId) {
    // Intentar obtener del token
    $headers = getallheaders();
    if (isset($headers['Authorization'])) {
        $authHeader = $headers['Authorization'];
        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = $matches[1];
            // Verificar token en sesión o base de datos
            // Por ahora usamos sesión
        }
    }
    
    if (!$clienteId) {
        http_response_code(401);
        echo json_encode(['error' => 'No autenticado']);
        exit;
    }
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Obtener perfil
        $cliente = queryOne(
            'SELECT id, nombre, dni, email, telefono, instagram FROM clientes WHERE id = ?',
            [$clienteId]
        );
        
        if (!$cliente) {
            http_response_code(404);
            echo json_encode(['error' => 'Cliente no encontrado']);
            exit;
        }
        
        echo json_encode($cliente);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        // Actualizar perfil
        $data = json_decode(file_get_contents('php://input'), true);
        
        $nombre = $data['nombre'] ?? null;
        $email = $data['email'] ?? null;
        $telefono = $data['telefono'] ?? null;
        $instagram = $data['instagram'] ?? null;
        
        // Obtener datos actuales
        $clienteActual = queryOne('SELECT * FROM clientes WHERE id = ?', [$clienteId]);
        
        if (!$clienteActual) {
            http_response_code(404);
            echo json_encode(['error' => 'Cliente no encontrado']);
            exit;
        }
        
        // Actualizar solo los campos proporcionados
        $nombre = $nombre ?? $clienteActual['nombre'];
        $email = $email ?? $clienteActual['email'];
        $telefono = $telefono ?? $clienteActual['telefono'];
        $instagram = $instagram ?? $clienteActual['instagram'];
        
        query(
            'UPDATE clientes SET nombre = ?, email = ?, telefono = ?, instagram = ? WHERE id = ?',
            [$nombre, $email, $telefono, $instagram, $clienteId]
        );
        
        $clienteActualizado = queryOne(
            'SELECT id, nombre, dni, email, telefono, instagram FROM clientes WHERE id = ?',
            [$clienteId]
        );
        
        echo json_encode([
            'message' => 'Perfil actualizado exitosamente',
            'cliente' => $clienteActualizado
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>


