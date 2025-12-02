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

// Función para crear la tabla si no existe
function crearTablaClientesSiNoExiste() {
    try {
        $conn = getConnection();
        
        // Verificar si existe
        $result = $conn->query("SHOW TABLES LIKE 'clientes'");
        if ($result->num_rows > 0) {
            $conn->close();
            return true; // Ya existe
        }
        
        // Crear la tabla
        $sql = "CREATE TABLE clientes (
            id INT PRIMARY KEY AUTO_INCREMENT,
            nombre VARCHAR(100) NOT NULL,
            dni VARCHAR(20) NOT NULL UNIQUE,
            email VARCHAR(255),
            telefono VARCHAR(20),
            instagram VARCHAR(100),
            password_hash VARCHAR(255),
            activo BOOLEAN DEFAULT TRUE,
            creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_dni (dni),
            INDEX idx_email (email)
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
    crearTablaClientesSiNoExiste();
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        $data = $_POST;
    }
    
    $nombre = trim($data['nombre'] ?? '');
    $dni = trim($data['dni'] ?? '');
    $email = trim($data['email'] ?? '');
    $telefono = trim($data['telefono'] ?? '');
    $instagram = trim($data['instagram'] ?? '');
    $password = $data['password'] ?? '';
    
    // Validaciones
    if (empty($nombre) || empty($dni) || empty($password)) {
        http_response_code(400);
        echo json_encode(['error' => 'Nombre, DNI y contraseña son requeridos']);
        exit;
    }
    
    // Verificar si el DNI ya existe
    $existe = queryOne('SELECT id FROM clientes WHERE dni = ?', [$dni]);
    if ($existe) {
        http_response_code(400);
        echo json_encode(['error' => 'Ya existe un cliente con este DNI']);
        exit;
    }
    
    // Hash de la contraseña
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    
    // Crear cliente
    $result = query(
        'INSERT INTO clientes (nombre, dni, email, telefono, instagram, password_hash) VALUES (?, ?, ?, ?, ?, ?)',
        [$nombre, $dni, $email ?: null, $telefono ?: null, $instagram ?: null, $passwordHash]
    );
    
    $clienteId = $result['insert_id'];
    
    // Generar token simple (usando sesión en lugar de JWT)
    $token = bin2hex(random_bytes(32));
    
    // Guardar token en sesión (o en base de datos)
    session_start();
    $_SESSION['cliente_id'] = $clienteId;
    $_SESSION['cliente_token'] = $token;
    
    // También guardamos en base de datos para verificación
    query('UPDATE clientes SET password_hash = ? WHERE id = ?', [$passwordHash, $clienteId]);
    
    http_response_code(201);
    echo json_encode([
        'message' => 'Cliente registrado exitosamente',
        'token' => $token,
        'cliente' => [
            'id' => $clienteId,
            'nombre' => $nombre,
            'dni' => $dni,
            'email' => $email,
            'telefono' => $telefono,
            'instagram' => $instagram
        ]
    ]);
    
    } catch (Exception $e) {
        http_response_code(500);
        $errorMessage = $e->getMessage();
        
        // Mensaje más amigable si la tabla no existe
        if (strpos($errorMessage, "doesn't exist") !== false || 
            strpos($errorMessage, "Table") !== false) {
            $errorMessage = "La tabla de clientes no existe. Por favor, ejecuta el script de instalación: http://localhost/portafolionikavida/verificar_y_crear_tablas.php";
        }
        
        echo json_encode([
            'error' => 'Error interno del servidor: ' . $errorMessage,
            'detalle' => $e->getMessage()
        ]);
    }
?>


