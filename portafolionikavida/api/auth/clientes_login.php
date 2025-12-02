<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        $data = $_POST;
    }
    
    $dni = trim($data['dni'] ?? '');
    $password = $data['password'] ?? '';
    
    if (empty($dni) || empty($password)) {
        http_response_code(400);
        echo json_encode(['error' => 'DNI y contraseña son requeridos']);
        exit;
    }
    
    // Buscar cliente
    $cliente = queryOne('SELECT * FROM clientes WHERE dni = ? AND activo = TRUE', [$dni]);
    
    if (!$cliente) {
        http_response_code(401);
        echo json_encode(['error' => 'DNI o contraseña incorrectos']);
        exit;
    }
    
    // Verificar contraseña
    if (!password_verify($password, $cliente['password_hash'])) {
        http_response_code(401);
        echo json_encode(['error' => 'DNI o contraseña incorrectos']);
        exit;
    }
    
    // Generar token
    $token = bin2hex(random_bytes(32));
    
    // Guardar en sesión
    session_start();
    $_SESSION['cliente_id'] = $cliente['id'];
    $_SESSION['cliente_token'] = $token;
    
    echo json_encode([
        'message' => 'Login exitoso',
        'token' => $token,
        'cliente' => [
            'id' => $cliente['id'],
            'nombre' => $cliente['nombre'],
            'dni' => $cliente['dni'],
            'email' => $cliente['email'],
            'telefono' => $cliente['telefono'],
            'instagram' => $cliente['instagram']
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor: ' . $e->getMessage()]);
}
?>


