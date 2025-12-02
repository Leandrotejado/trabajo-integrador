<?php
// Script completo que crea la tabla y los usuarios admin de una vez
require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Instalar Admin Completo - Nikavida</title>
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
        th { background: rgba(212, 96, 140, 0.2); color: #d4608c; }
    </style>
</head>
<body>
    <h1>🔐 Instalación Completa de Administradores</h1>
    
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['instalar'])) {
        try {
            $conn = getConnection();
            
            echo "<h2>Instalando...</h2>";
            
            // PASO 1: Crear tabla si no existe
            echo "<div class='info'>📋 Paso 1: Verificando tabla 'administradores'...</div>";
            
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
                    echo "<div class='success'>✅ Tabla 'administradores' creada exitosamente</div>";
                } else {
                    throw new Exception("Error al crear tabla: " . $conn->error);
                }
            } else {
                echo "<div class='info'>ℹ️ Tabla 'administradores' ya existe</div>";
            }
            
            // PASO 2: Crear usuarios
            echo "<div class='info'>📋 Paso 2: Creando usuarios administradores...</div>";
            
            $usuarios = [
                ['usuario' => 'admin', 'password' => 'admin123', 'nombre' => 'Administrador Principal'],
                ['usuario' => 'test', 'password' => 'test123', 'nombre' => 'Usuario de Prueba'],
                ['usuario' => 'lean', 'password' => '123456', 'nombre' => 'Lean - Administrador']
            ];
            
            foreach ($usuarios as $user) {
                $usuario = $user['usuario'];
                $password = $user['password'];
                $nombreCompleto = $user['nombre'];
                $email = $usuario . '@nikavida.com';
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                
                // Verificar si existe
                $stmt = $conn->prepare("SELECT id FROM administradores WHERE nombre_usuario = ?");
                $stmt->bind_param("s", $usuario);
                $stmt->execute();
                $result = $stmt->get_result();
                $existe = $result->num_rows > 0;
                $stmt->close();
                
                if ($existe) {
                    // Actualizar
                    $stmt = $conn->prepare("UPDATE administradores SET password_hash = ?, activo = TRUE, nombre_completo = ?, email = ? WHERE nombre_usuario = ?");
                    $stmt->bind_param("ssss", $passwordHash, $nombreCompleto, $email, $usuario);
                    $stmt->execute();
                    $stmt->close();
                    echo "<div class='info'>ℹ️ Usuario '$usuario' actualizado</div>";
                } else {
                    // Crear nuevo
                    $stmt = $conn->prepare("INSERT INTO administradores (nombre_usuario, password_hash, nombre_completo, email, activo) VALUES (?, ?, ?, ?, TRUE)");
                    $stmt->bind_param("ssss", $usuario, $passwordHash, $nombreCompleto, $email);
                    $stmt->execute();
                    $stmt->close();
                    echo "<div class='success'>✅ Usuario '$usuario' creado</div>";
                }
            }
            
            // PASO 3: Verificar que todo esté bien
            echo "<div class='info'>📋 Paso 3: Verificando usuarios creados...</div>";
            
            $result = $conn->query("SELECT nombre_usuario, nombre_completo, activo FROM administradores");
            $usuarios_creados = [];
            while ($row = $result->fetch_assoc()) {
                $usuarios_creados[] = $row;
            }
            
            $conn->close();
            
            echo "<div class='success' style='margin-top: 20px;'>";
            echo "<h3>✅ ¡Instalación Completada Exitosamente!</h3>";
            echo "<p><strong>Usuarios administradores disponibles:</strong></p>";
            echo "<table>";
            echo "<tr><th>Usuario</th><th>Contraseña</th><th>Nombre</th><th>Estado</th></tr>";
            echo "<tr><td><strong>admin</strong></td><td><strong>admin123</strong></td><td>Administrador Principal</td><td>✅ Activo</td></tr>";
            echo "<tr><td><strong>test</strong></td><td><strong>test123</strong></td><td>Usuario de Prueba</td><td>✅ Activo</td></tr>";
            echo "<tr><td><strong>lean</strong></td><td><strong>123456</strong></td><td>Lean - Administrador</td><td>✅ Activo</td></tr>";
            echo "</table>";
            echo "<p style='margin-top: 20px;'><a href='admin-login.html' style='color: #d4608c; font-weight: bold; font-size: 18px;'>➡️ Ir al Login de Administrador</a></p>";
            echo "</div>";
            
        } catch (Exception $e) {
            echo "<div class='error'>";
            echo "<h3>❌ Error</h3>";
            echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p><strong>Detalles:</strong></p>";
            echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
            echo "</div>";
        }
    } else {
        // Mostrar información
        echo "<div class='info'>";
        echo "<h2>Instalación Completa de Administradores</h2>";
        echo "<p>Este script hará lo siguiente:</p>";
        echo "<ol>";
        echo "<li>Verificará si la tabla 'administradores' existe</li>";
        echo "<li>Creará la tabla si no existe</li>";
        echo "<li>Creará 3 usuarios administradores:</li>";
        echo "</ol>";
        echo "<table>";
        echo "<tr><th>Usuario</th><th>Contraseña</th><th>Nombre</th></tr>";
        echo "<tr><td><strong>admin</strong></td><td><strong>admin123</strong></td><td>Administrador Principal</td></tr>";
        echo "<tr><td><strong>test</strong></td><td><strong>test123</strong></td><td>Usuario de Prueba</td></tr>";
        echo "<tr><td><strong>lean</strong></td><td><strong>123456</strong></td><td>Lean - Administrador</td></tr>";
        echo "</table>";
        echo "</div>";
        
        echo "<div style='margin: 20px 0; padding: 20px; background: rgba(26,13,19,0.5); border-radius: 10px;'>";
        echo "<form method='POST'>";
        echo "<button type='submit' name='instalar'>🚀 Instalar Todo (Tabla + Usuarios)</button>";
        echo "</form>";
        echo "</div>";
        
        // Verificar estado actual
        try {
            $conn = getConnection();
            
            echo "<div class='info'>";
            echo "<h3>Estado Actual</h3>";
            
            $result = $conn->query("SHOW TABLES LIKE 'administradores'");
            if ($result->num_rows > 0) {
                echo "<p>✅ Tabla 'administradores' existe</p>";
                
                $result = $conn->query("SELECT nombre_usuario, nombre_completo, activo FROM administradores");
                if ($result->num_rows > 0) {
                    echo "<p><strong>Usuarios existentes:</strong></p>";
                    echo "<ul>";
                    while ($row = $result->fetch_assoc()) {
                        echo "<li>{$row['nombre_usuario']} - {$row['nombre_completo']} (" . ($row['activo'] ? 'Activo' : 'Inactivo') . ")</li>";
                    }
                    echo "</ul>";
                } else {
                    echo "<p>⚠️ No hay usuarios creados aún</p>";
                }
            } else {
                echo "<p>❌ Tabla 'administradores' NO existe</p>";
                echo "<p>Necesitas ejecutar la instalación</p>";
            }
            
            $conn->close();
            echo "</div>";
            
        } catch (Exception $e) {
            echo "<div class='error'>Error al verificar: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
    ?>
</body>
</html>

