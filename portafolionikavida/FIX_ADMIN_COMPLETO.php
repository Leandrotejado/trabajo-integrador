<?php
// Script completo para arreglar todo lo relacionado con administradores
require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Fix Admin Completo</title>
    <style>
        body { font-family: Arial; max-width: 900px; margin: 50px auto; padding: 20px; background: #1a0d13; color: #f5e6ed; }
        .success { background: rgba(76, 175, 80, 0.3); border: 2px solid #4caf50; color: #81c784; padding: 15px; border-radius: 10px; margin: 10px 0; }
        .error { background: rgba(244, 67, 54, 0.3); border: 2px solid #f44336; color: #e57373; padding: 15px; border-radius: 10px; margin: 10px 0; }
        h1 { color: #d4608c; }
        .credenciales-box { background: rgba(45, 24, 35, 0.8); padding: 20px; border-radius: 10px; margin: 20px 0; border: 2px solid rgba(212, 96, 140, 0.5); }
        .credencial-item { margin: 10px 0; padding: 10px; background: rgba(26, 13, 19, 0.5); border-radius: 5px; }
    </style>
</head>
<body>
    <h1>🔧 Fix Completo - Administradores</h1>
    
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ejecutar'])) {
        try {
            $conn = getConnection();
            
            echo "<h2>Ejecutando fix completo...</h2>";
            
            // 1. Crear tabla
            echo "<div>📋 Paso 1: Creando tabla 'administradores'...</div>";
            
            $conn->query("DROP TABLE IF EXISTS administradores");
            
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
                echo "<div class='success'>✅ Tabla creada</div>";
            } else {
                throw new Exception("Error: " . $conn->error);
            }
            
            // 2. Crear usuarios
            echo "<div>📋 Paso 2: Creando usuarios...</div>";
            
            $usuarios = [
                ['usuario' => 'admin', 'password' => 'admin123'],
                ['usuario' => 'test', 'password' => 'test123'],
                ['usuario' => 'lean', 'password' => '123456']
            ];
            
            foreach ($usuarios as $user) {
                $hash = password_hash($user['password'], PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO administradores (nombre_usuario, password_hash, nombre_completo, email, activo) VALUES (?, ?, ?, ?, TRUE)");
                $nombreCompleto = ucfirst($user['usuario']) . ' - Administrador';
                $email = $user['usuario'] . '@nikavida.com';
                $stmt->bind_param("ssss", $user['usuario'], $hash, $nombreCompleto, $email);
                $stmt->execute();
                $stmt->close();
                echo "<div class='success'>✅ Usuario '{$user['usuario']}' creado</div>";
            }
            
            // 3. Verificar
            echo "<div>📋 Paso 3: Verificando...</div>";
            $result = $conn->query("SELECT nombre_usuario FROM administradores");
            $total = $result->num_rows;
            echo "<div class='success'>✅ Total de usuarios: $total</div>";
            
            $conn->close();
            
            echo "<div class='credenciales-box'>";
            echo "<h2 style='color: #d4608c;'>✅ ¡Todo Listo! Credenciales:</h2>";
            echo "<div class='credencial-item'><strong>Usuario 1:</strong> admin | <strong>Contraseña:</strong> admin123</div>";
            echo "<div class='credencial-item'><strong>Usuario 2:</strong> test | <strong>Contraseña:</strong> test123</div>";
            echo "<div class='credencial-item'><strong>Usuario 3:</strong> lean | <strong>Contraseña:</strong> 123456</div>";
            echo "<p style='margin-top: 20px;'><a href='admin-login.html' style='color: #d4608c; font-weight: bold; font-size: 18px;'>➡️ Ir al Login</a></p>";
            echo "</div>";
            
        } catch (Exception $e) {
            echo "<div class='error'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    } else {
        echo "<p>Este script va a:</p>";
        echo "<ol>";
        echo "<li>Eliminar la tabla administradores si existe</li>";
        echo "<li>Crear la tabla de nuevo</li>";
        echo "<li>Crear 3 usuarios admin de prueba</li>";
        echo "</ol>";
        echo "<form method='POST'>";
        echo "<button type='submit' name='ejecutar' style='background: #d4608c; color: white; border: none; padding: 15px 30px; border-radius: 8px; cursor: pointer; font-size: 18px;'>🚀 Ejecutar Fix Completo</button>";
        echo "</form>";
    }
    ?>
</body>
</html>

