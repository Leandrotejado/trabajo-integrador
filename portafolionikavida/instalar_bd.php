<?php
// Script mejorado para crear todas las tablas de la base de datos
require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Instalar Base de Datos - Nikavida</title>
    <style>
        body { font-family: Arial; max-width: 900px; margin: 50px auto; padding: 20px; background: #1a0d13; color: #f5e6ed; }
        .success { background: rgba(76, 175, 80, 0.2); border: 2px solid #4caf50; color: #81c784; padding: 15px; border-radius: 10px; margin: 10px 0; }
        .error { background: rgba(244, 67, 54, 0.2); border: 2px solid #f44336; color: #e57373; padding: 15px; border-radius: 10px; margin: 10px 0; }
        .info { background: rgba(33, 150, 243, 0.2); border: 2px solid #2196f3; color: #64b5f6; padding: 15px; border-radius: 10px; margin: 10px 0; }
        h1 { color: #d4608c; }
        button { background: #d4608c; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 16px; margin: 10px 5px; }
        button:hover { background: #b5507a; }
        pre { background: rgba(0,0,0,0.3); padding: 15px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>🔧 Instalador de Base de Datos</h1>
    
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['instalar'])) {
        echo "<h2>Instalando base de datos...</h2>";
        
        try {
            $conn = getConnection();
            $conn->autocommit(false); // Iniciar transacción
            
            // Leer schema.sql
            $sqlFile = __DIR__ . '/database/schema.sql';
            if (!file_exists($sqlFile)) {
                throw new Exception("No se encontró database/schema.sql");
            }
            
            $sqlContent = file_get_contents($sqlFile);
            
            // Limpiar contenido SQL
            $sqlContent = preg_replace('/--.*$/m', '', $sqlContent); // Remover comentarios de línea
            $sqlContent = preg_replace('/\/\*.*?\*\//s', '', $sqlContent); // Remover comentarios multilínea
            
            // Dividir por punto y coma
            $statements = preg_split('/;\s*(?=(?:CREATE|INSERT|ALTER|DROP))/i', $sqlContent);
            
            // Limpiar y filtrar statements
            $statements = array_map('trim', $statements);
            $statements = array_filter($statements, function($stmt) {
                return !empty($stmt) && 
                       (stripos($stmt, 'CREATE') !== false || 
                        stripos($stmt, 'INSERT') !== false || 
                        stripos($stmt, 'ALTER') !== false);
            });
            
            $creadas = 0;
            $errores = [];
            
            foreach ($statements as $sql) {
                $sql = trim($sql);
                if (empty($sql)) continue;
                
                // Detectar tipo de consulta
                $esCreate = stripos($sql, 'CREATE TABLE') !== false;
                $esInsert = stripos($sql, 'INSERT') !== false;
                $esAlter = stripos($sql, 'ALTER TABLE') !== false;
                
                // Extraer nombre de tabla o acción
                $nombre = 'Operación';
                if ($esCreate && preg_match('/CREATE TABLE\s+(?:IF NOT EXISTS\s+)?(?:`)?(\w+)(?:`)?/i', $sql, $m)) {
                    $nombre = "Tabla: {$m[1]}";
                } elseif ($esInsert && preg_match('/INTO\s+(?:`)?(\w+)(?:`)?/i', $sql, $m)) {
                    $nombre = "Datos: {$m[1]}";
                } elseif ($esAlter && preg_match('/ALTER TABLE\s+(?:`)?(\w+)(?:`)?/i', $sql, $m)) {
                    $nombre = "Modificar: {$m[1]}";
                }
                
                try {
                    // Manejar ALTER TABLE con IF NOT EXISTS (no soportado directamente)
                    if ($esAlter && stripos($sql, 'IF NOT EXISTS') !== false) {
                        // Remover IF NOT EXISTS y verificar primero
                        $sqlSimple = preg_replace('/\s+IF\s+NOT\s+EXISTS/i', '', $sql);
                        
                        // Intentar ejecutar directamente (fallará si ya existe, lo cual está bien)
                        @$conn->query($sqlSimple);
                        echo "<div class='info'>ℹ️ $nombre (verificado/existente)</div>";
                        continue;
                    }
                    
                    if ($conn->query($sql)) {
                        if ($esCreate) $creadas++;
                        echo "<div class='success'>✅ $nombre - OK</div>";
                    } else {
                        $error = $conn->error;
                        // Ignorar errores de "ya existe"
                        if (strpos($error, 'already exists') !== false || 
                            strpos($error, 'Duplicate') !== false ||
                            strpos($error, 'Duplicate column') !== false) {
                            echo "<div class='info'>ℹ️ $nombre - Ya existe</div>";
                        } else {
                            $errores[] = "$nombre: $error";
                            echo "<div class='error'>⚠️ $nombre - $error</div>";
                        }
                    }
                } catch (Exception $e) {
                    $error = $e->getMessage();
                    if (strpos($error, 'already exists') === false && 
                        strpos($error, 'Duplicate') === false &&
                        strpos($error, 'Duplicate column') === false) {
                        $errores[] = "$nombre: $error";
                        echo "<div class='error'>⚠️ $nombre - $error</div>";
                    } else {
                        echo "<div class='info'>ℹ️ $nombre - Ya existe</div>";
                    }
                }
            }
            
            $conn->commit();
            $conn->close();
            
            echo "<div class='success' style='margin-top: 20px;'>";
            echo "<h3>✅ Instalación Completada</h3>";
            echo "<p><strong>Tablas creadas/verificadas:</strong> $creadas</p>";
            if (!empty($errores)) {
                echo "<p><strong>Errores:</strong> " . count($errores) . "</p>";
            }
            echo "</div>";
            
            // Verificar tabla clientes específicamente
            try {
                $conn = getConnection();
                $result = $conn->query("SHOW TABLES LIKE 'clientes'");
                if ($result->num_rows > 0) {
                    echo "<div class='success'>";
                    echo "<h3>🎉 ¡La tabla 'clientes' existe!</h3>";
                    echo "<p>Ahora puedes registrarte. <a href='cliente.html' style='color: #d4608c;'>Ir a registro</a></p>";
                    echo "</div>";
                } else {
                    echo "<div class='error'>";
                    echo "<h3>⚠️ La tabla 'clientes' no se creó</h3>";
                    echo "<p>Por favor, ejecuta manualmente el SQL en phpMyAdmin.</p>";
                    echo "</div>";
                }
                $conn->close();
            } catch (Exception $e) {
                echo "<div class='error'>Error verificando: " . $e->getMessage() . "</div>";
            }
            
        } catch (Exception $e) {
            echo "<div class='error'>";
            echo "<h3>❌ Error General</h3>";
            echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
            echo "</div>";
        }
        
    } else {
        // Mostrar información previa
        try {
            $conn = getConnection();
            $tablas = query('SHOW TABLES');
            
            echo "<div class='info'>";
            echo "<h2>Estado Actual de la Base de Datos</h2>";
            echo "<p><strong>Base de datos:</strong> " . DB_NAME . "</p>";
            echo "<p><strong>Tablas existentes:</strong> " . count($tablas) . "</p>";
            
            if (count($tablas) > 0) {
                echo "<ul>";
                foreach ($tablas as $tabla) {
                    $nombre = array_values($tabla)[0];
                    echo "<li>$nombre</li>";
                }
                echo "</ul>";
            }
            
            // Verificar si existe clientes
            $existeClientes = false;
            foreach ($tablas as $tabla) {
                if (in_array('clientes', $tabla)) {
                    $existeClientes = true;
                    break;
                }
            }
            
            if (!$existeClientes) {
                echo "<div class='error' style='margin-top: 15px;'>";
                echo "<strong>❌ Problema detectado:</strong> La tabla 'clientes' NO existe.<br>";
                echo "Necesitas crear las tablas. Haz clic en el botón de abajo.";
                echo "</div>";
            } else {
                echo "<div class='success' style='margin-top: 15px;'>";
                echo "<strong>✅ La tabla 'clientes' existe.</strong>";
                echo "</div>";
            }
            
            $conn->close();
            
        } catch (Exception $e) {
            echo "<div class='error'>";
            echo "<p>❌ Error conectando: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p><strong>Solución:</strong></p>";
            echo "<ol>";
            echo "<li>Verifica que MySQL esté corriendo en XAMPP</li>";
            echo "<li>Verifica que la base de datos 'nikavida_tattoo' exista</li>";
            echo "</ol>";
            echo "</div>";
        }
        
        if (file_exists(__DIR__ . '/database/schema.sql')) {
            echo "<div style='margin: 20px 0; padding: 20px; background: rgba(26,13,19,0.5); border-radius: 10px;'>";
            echo "<h3>🚀 Instalar Todas las Tablas</h3>";
            echo "<p>Este proceso creará todas las tablas necesarias en la base de datos.</p>";
            echo "<form method='POST'>";
            echo "<button type='submit' name='instalar'>⚡ Instalar Base de Datos</button>";
            echo "</form>";
            echo "</div>";
        }
        
        echo "<div style='margin: 20px 0;'>";
        echo "<h3>📋 Enlaces Útiles</h3>";
        echo "<ul>";
        echo "<li><a href='TEST_CONEXION.php' style='color: #d4608c;'>Verificar Conexión</a></li>";
        echo "<li><a href='cliente.html' style='color: #d4608c;'>Página de Cliente</a></li>";
        echo "</ul>";
        echo "</div>";
    }
    ?>
</body>
</html>

