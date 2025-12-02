<?php
// Script simple para crear la tabla administradores
require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear Tabla Administradores</title>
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
    <h1>🔐 Crear Tabla Administradores</h1>
    
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear'])) {
        try {
            $conn = getConnection();
            
            echo "<h2>Creando tabla...</h2>";
            
            // Verificar si ya existe
            $result = $conn->query("SHOW TABLES LIKE 'administradores'");
            if ($result->num_rows > 0) {
                echo "<div class='info'>";
                echo "<h3>ℹ️ La tabla 'administradores' ya existe</h3>";
                echo "<p>No necesitas crearla. Puedes crear el usuario admin directamente.</p>";
                echo "<p><a href='crear_admin_lean.php' style='color: #d4608c; font-weight: bold;'>➡️ Crear Usuario Admin 'lean'</a></p>";
                echo "</div>";
            } else {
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
                    echo "<div class='success'>";
                    echo "<h3>✅ ¡Tabla 'administradores' creada exitosamente!</h3>";
                    echo "<p>Ahora puedes crear el usuario administrador.</p>";
                    echo "<p><a href='crear_admin_lean.php' style='color: #d4608c; font-weight: bold; font-size: 18px;'>➡️ Crear Usuario Admin 'lean'</a></p>";
                    echo "</div>";
                } else {
                    throw new Exception("Error al crear la tabla: " . $conn->error);
                }
            }
            
            $conn->close();
            
        } catch (Exception $e) {
            echo "<div class='error'>";
            echo "<h3>❌ Error</h3>";
            echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
            echo "</div>";
        }
    } else {
        // Verificar estado actual
        try {
            $conn = getConnection();
            
            echo "<h2>Estado Actual</h2>";
            
            // Verificar si la tabla existe
            $result = $conn->query("SHOW TABLES LIKE 'administradores'");
            
            if ($result->num_rows > 0) {
                echo "<div class='success'>";
                echo "<h3>✅ La tabla 'administradores' ya existe</h3>";
                echo "<p>No necesitas crearla. Puedes crear el usuario admin directamente.</p>";
                echo "<p><a href='crear_admin_lean.php' style='color: #d4608c; font-weight: bold; font-size: 18px;'>➡️ Crear Usuario Admin 'lean'</a></p>";
                echo "</div>";
            } else {
                echo "<div class='error'>";
                echo "<h3>❌ La tabla 'administradores' NO existe</h3>";
                echo "<p>Necesitas crearla. Haz clic en el botón de abajo.</p>";
                echo "</div>";
                
                echo "<div style='margin: 20px 0; padding: 20px; background: rgba(26,13,19,0.5); border-radius: 10px;'>";
                echo "<h3>🚀 Crear Tabla Administradores</h3>";
                echo "<form method='POST'>";
                echo "<button type='submit' name='crear'>⚡ Crear Tabla Administradores</button>";
                echo "</form>";
                echo "</div>";
            }
            
            $conn->close();
            
        } catch (Exception $e) {
            echo "<div class='error'>";
            echo "<h3>❌ Error de Conexión</h3>";
            echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p><strong>Solución:</strong></p>";
            echo "<ol>";
            echo "<li>Verifica que MySQL esté corriendo en XAMPP</li>";
            echo "<li>Verifica que la base de datos 'nikavida_tattoo' exista</li>";
            echo "<li>Verifica las credenciales en config/database.php</li>";
            echo "</ol>";
            echo "</div>";
        }
    }
    ?>
    
    <div style='margin-top: 30px; padding: 15px; background: rgba(26,13,19,0.3); border-radius: 10px;'>
        <h3>📋 Otros Scripts Disponibles</h3>
        <ul>
            <li><a href='crear_admin_lean.php' style='color: #d4608c;'>Crear usuario admin 'lean'</a></li>
            <li><a href='crear_todas_tablas.php' style='color: #d4608c;'>Crear todas las tablas</a></li>
            <li><a href='TEST_CONEXION.php' style='color: #d4608c;'>Verificar conexión</a></li>
        </ul>
    </div>
</body>
</html>

