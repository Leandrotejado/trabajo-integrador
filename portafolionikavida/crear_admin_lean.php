<?php
// Script para crear el usuario administrador "lean" con contraseña "123456"
require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear Admin - Nikavida</title>
    <style>
        body { font-family: Arial; max-width: 800px; margin: 50px auto; padding: 20px; background: #1a0d13; color: #f5e6ed; }
        .success { background: rgba(76, 175, 80, 0.3); border: 2px solid #4caf50; color: #81c784; padding: 20px; border-radius: 10px; margin: 15px 0; }
        .error { background: rgba(244, 67, 54, 0.3); border: 2px solid #f44336; color: #e57373; padding: 20px; border-radius: 10px; margin: 15px 0; }
        .info { background: rgba(33, 150, 243, 0.3); border: 2px solid #2196f3; color: #64b5f6; padding: 20px; border-radius: 10px; margin: 15px 0; }
        h1 { color: #d4608c; }
        button { background: #d4608c; color: white; border: none; padding: 15px 30px; border-radius: 8px; cursor: pointer; font-size: 18px; margin: 10px 0; }
        button:hover { background: #b5507a; }
    </style>
</head>
<body>
    <h1>🔐 Crear Usuario Administrador</h1>
    
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear'])) {
        try {
            $conn = getConnection();
            
            // Verificar si la tabla existe
            $result = $conn->query("SHOW TABLES LIKE 'administradores'");
            if ($result->num_rows == 0) {
                // Crear tabla si no existe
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
            
            // Verificar si ya existe el usuario "lean"
            $result = $conn->query("SELECT id FROM administradores WHERE nombre_usuario = 'lean'");
            if ($result->num_rows > 0) {
                echo "<div class='info'>";
                echo "<h3>ℹ️ El usuario 'lean' ya existe</h3>";
                echo "<p>Se actualizará la contraseña a '123456'</p>";
                echo "</div>";
                
                // Actualizar contraseña
                $passwordHash = password_hash('123456', PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE administradores SET password_hash = ?, activo = TRUE WHERE nombre_usuario = 'lean'");
                $stmt->bind_param("s", $passwordHash);
                $stmt->execute();
                $stmt->close();
                
                echo "<div class='success'>";
                echo "<h3>✅ Usuario 'lean' actualizado exitosamente</h3>";
                echo "<p><strong>Usuario:</strong> lean</p>";
                echo "<p><strong>Contraseña:</strong> 123456</p>";
                echo "<p><a href='admin-login.html' style='color: #d4608c;'>➡️ Ir al Login de Administrador</a></p>";
                echo "</div>";
            } else {
                // Crear nuevo usuario
                $passwordHash = password_hash('123456', PASSWORD_DEFAULT);
                $nombreCompleto = 'Lean - Administrador';
                $email = 'lean@nikavida.com';
                
                $stmt = $conn->prepare("INSERT INTO administradores (nombre_usuario, password_hash, nombre_completo, email, activo) VALUES (?, ?, ?, ?, TRUE)");
                $stmt->bind_param("ssss", $nombreUsuario, $passwordHash, $nombreCompleto, $email);
                
                $nombreUsuario = 'lean';
                
                if ($stmt->execute()) {
                    echo "<div class='success'>";
                    echo "<h3>✅ Usuario administrador 'lean' creado exitosamente</h3>";
                    echo "<p><strong>Usuario:</strong> lean</p>";
                    echo "<p><strong>Contraseña:</strong> 123456</p>";
                    echo "<p><a href='admin-login.html' style='color: #d4608c; font-weight: bold; font-size: 18px;'>➡️ Ir al Login de Administrador</a></p>";
                    echo "</div>";
                } else {
                    throw new Exception("Error al crear usuario: " . $stmt->error);
                }
                
                $stmt->close();
            }
            
            $conn->close();
            
        } catch (Exception $e) {
            echo "<div class='error'>";
            echo "<h3>❌ Error</h3>";
            echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
            echo "</div>";
        }
    } else {
        echo "<div class='info'>";
        echo "<h2>Crear Usuario Administrador</h2>";
        echo "<p>Este script creará un usuario administrador con:</p>";
        echo "<ul>";
        echo "<li><strong>Usuario:</strong> lean</li>";
        echo "<li><strong>Contraseña:</strong> 123456</li>";
        echo "</ul>";
        echo "<p>Haz clic en el botón para crearlo:</p>";
        echo "</div>";
        
        echo "<div style='margin: 20px 0; padding: 20px; background: rgba(26,13,19,0.5); border-radius: 10px;'>";
        echo "<form method='POST'>";
        echo "<button type='submit' name='crear'>🔐 Crear Usuario Administrador 'lean'</button>";
        echo "</form>";
        echo "</div>";
    }
    ?>
</body>
</html>

