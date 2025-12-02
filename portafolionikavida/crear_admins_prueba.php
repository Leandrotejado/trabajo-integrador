<?php
// Script para crear múltiples usuarios administradores de prueba
require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear Admins de Prueba - Nikavida</title>
    <style>
        body { font-family: Arial; max-width: 900px; margin: 50px auto; padding: 20px; background: #1a0d13; color: #f5e6ed; }
        .success { background: rgba(76, 175, 80, 0.3); border: 2px solid #4caf50; color: #81c784; padding: 20px; border-radius: 10px; margin: 15px 0; }
        .error { background: rgba(244, 67, 54, 0.3); border: 2px solid #f44336; color: #e57373; padding: 20px; border-radius: 10px; margin: 15px 0; }
        .info { background: rgba(33, 150, 243, 0.3); border: 2px solid #2196f3; color: #64b5f6; padding: 20px; border-radius: 10px; margin: 15px 0; }
        h1 { color: #d4608c; }
        button { background: #d4608c; color: white; border: none; padding: 15px 30px; border-radius: 8px; cursor: pointer; font-size: 18px; margin: 10px 5px; }
        button:hover { background: #b5507a; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid rgba(212, 96, 140, 0.3); }
        th { background: rgba(212, 96, 140, 0.2); color: var(--accent-pink); }
        .credenciales { background: rgba(45, 24, 35, 0.5); padding: 15px; border-radius: 10px; margin: 10px 0; }
    </style>
</head>
<body>
    <h1>🔐 Crear Usuarios Administradores de Prueba</h1>
    
    <?php
    // Usuarios de prueba a crear
    $usuarios_prueba = [
        ['usuario' => 'admin', 'password' => 'admin123', 'nombre' => 'Administrador Principal'],
        ['usuario' => 'test', 'password' => 'test123', 'nombre' => 'Usuario de Prueba'],
        ['usuario' => 'lean', 'password' => '123456', 'nombre' => 'Lean - Administrador']
    ];
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear'])) {
        try {
            $conn = getConnection();
            
            // Verificar y crear tabla si no existe
            $result = $conn->query("SHOW TABLES LIKE 'administradores'");
            if ($result->num_rows == 0) {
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
                    echo "<div class='success'>✅ Tabla 'administradores' creada</div>";
                } else {
                    throw new Exception("Error al crear tabla: " . $conn->error);
                }
            }
            
            echo "<h2>Creando usuarios administradores...</h2>";
            
            $creados = 0;
            $actualizados = 0;
            
            foreach ($usuarios_prueba as $user) {
                $usuario = $user['usuario'];
                $password = $user['password'];
                $nombreCompleto = $user['nombre'];
                $email = $usuario . '@nikavida.com';
                
                // Verificar si ya existe
                $stmt = $conn->prepare("SELECT id FROM administradores WHERE nombre_usuario = ?");
                $stmt->bind_param("s", $usuario);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                
                if ($result->num_rows > 0) {
                    // Actualizar
                    $stmt = $conn->prepare("UPDATE administradores SET password_hash = ?, activo = TRUE, nombre_completo = ?, email = ? WHERE nombre_usuario = ?");
                    $stmt->bind_param("ssss", $passwordHash, $nombreCompleto, $email, $usuario);
                    $stmt->execute();
                    $stmt->close();
                    $actualizados++;
                    echo "<div class='info'>ℹ️ Usuario '$usuario' actualizado</div>";
                } else {
                    // Crear nuevo
                    $stmt = $conn->prepare("INSERT INTO administradores (nombre_usuario, password_hash, nombre_completo, email, activo) VALUES (?, ?, ?, ?, TRUE)");
                    $stmt->bind_param("ssss", $usuario, $passwordHash, $nombreCompleto, $email);
                    $stmt->execute();
                    $stmt->close();
                    $creados++;
                    echo "<div class='success'>✅ Usuario '$usuario' creado</div>";
                }
            }
            
            $conn->close();
            
            echo "<div class='success' style='margin-top: 20px;'>";
            echo "<h3>✅ Proceso Completado</h3>";
            echo "<p><strong>Usuarios creados:</strong> $creados</p>";
            echo "<p><strong>Usuarios actualizados:</strong> $actualizados</p>";
            echo "</div>";
            
            // Mostrar credenciales
            echo "<div class='info' style='margin-top: 20px;'>";
            echo "<h3>📋 Credenciales de Usuarios Administradores</h3>";
            echo "<table>";
            echo "<tr><th>Usuario</th><th>Contraseña</th><th>Nombre</th></tr>";
            foreach ($usuarios_prueba as $user) {
                echo "<tr>";
                echo "<td><strong>{$user['usuario']}</strong></td>";
                echo "<td><strong>{$user['password']}</strong></td>";
                echo "<td>{$user['nombre']}</td>";
                echo "</tr>";
            }
            echo "</table>";
            echo "<p style='margin-top: 15px;'><a href='admin-login.html' style='color: #d4608c; font-weight: bold; font-size: 18px;'>➡️ Ir al Login de Administrador</a></p>";
            echo "</div>";
            
        } catch (Exception $e) {
            echo "<div class='error'>";
            echo "<h3>❌ Error</h3>";
            echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
            echo "</div>";
        }
    } else {
        // Mostrar información
        echo "<div class='info'>";
        echo "<h2>Crear Usuarios Administradores de Prueba</h2>";
        echo "<p>Este script creará los siguientes usuarios administradores:</p>";
        echo "<table>";
        echo "<tr><th>Usuario</th><th>Contraseña</th><th>Nombre</th></tr>";
        foreach ($usuarios_prueba as $user) {
            echo "<tr>";
            echo "<td><strong>{$user['usuario']}</strong></td>";
            echo "<td><strong>{$user['password']}</strong></td>";
            echo "<td>{$user['nombre']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        echo "<p>Haz clic en el botón para crearlos:</p>";
        echo "</div>";
        
        echo "<div style='margin: 20px 0; padding: 20px; background: rgba(26,13,19,0.5); border-radius: 10px;'>";
        echo "<form method='POST'>";
        echo "<button type='submit' name='crear'>🔐 Crear Todos los Usuarios Admin</button>";
        echo "</form>";
        echo "</div>";
    }
    ?>
</body>
</html>

