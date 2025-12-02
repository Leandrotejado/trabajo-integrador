<?php
// Script para crear todas las tablas de la base de datos automáticamente
require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Tablas - Nikavida Tattoo</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 50px auto;
            padding: 20px;
            background: #1a0d13;
            color: #f5e6ed;
        }
        .success {
            background: rgba(76, 175, 80, 0.2);
            border: 2px solid rgba(76, 175, 80, 0.5);
            color: #81c784;
            padding: 15px;
            border-radius: 10px;
            margin: 10px 0;
        }
        .error {
            background: rgba(244, 67, 54, 0.2);
            border: 2px solid rgba(244, 67, 54, 0.5);
            color: #e57373;
            padding: 15px;
            border-radius: 10px;
            margin: 10px 0;
        }
        .info {
            background: rgba(33, 150, 243, 0.2);
            border: 2px solid rgba(33, 150, 243, 0.5);
            color: #64b5f6;
            padding: 15px;
            border-radius: 10px;
            margin: 10px 0;
        }
        h1 {
            color: #d4608c;
        }
        button {
            background: #d4608c;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            margin: 10px 5px;
        }
        button:hover {
            background: #b5507a;
        }
        pre {
            background: rgba(0, 0, 0, 0.3);
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        .step {
            margin: 20px 0;
            padding: 15px;
            background: rgba(26, 13, 19, 0.5);
            border-radius: 10px;
            border-left: 4px solid #d4608c;
        }
    </style>
</head>
<body>
    <h1>🔧 Crear Tablas de Base de Datos</h1>
    
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_tablas'])) {
        echo "<h2>Ejecutando script SQL...</h2>";
        
        try {
            // Leer el archivo schema.sql
            $sqlFile = __DIR__ . '/database/schema.sql';
            
            if (!file_exists($sqlFile)) {
                throw new Exception("No se encontró el archivo schema.sql");
            }
            
            $sqlContent = file_get_contents($sqlFile);
            
            if (empty($sqlContent)) {
                throw new Exception("El archivo schema.sql está vacío");
            }
            
            // Separar las consultas por punto y coma
            // Remover comentarios y líneas vacías
            $sqlContent = preg_replace('/--.*$/m', '', $sqlContent);
            $sqlContent = preg_replace('/\/\*.*?\*\//s', '', $sqlContent);
            
            // Dividir en consultas individuales
            $queries = array_filter(
                array_map('trim', explode(';', $sqlContent)),
                function($query) {
                    return !empty($query) && stripos($query, 'CREATE') !== false;
                }
            );
            
            $conn = getConnection();
            $tablasCreadas = 0;
            $errores = [];
            
            // Ejecutar cada consulta
            foreach ($queries as $query) {
                $query = trim($query);
                if (empty($query)) continue;
                
                // Extraer nombre de tabla para mostrar
                if (preg_match('/CREATE TABLE(?: IF NOT EXISTS)?\s+(?:`)?(\w+)(?:`)?/i', $query, $matches)) {
                    $tablaNombre = $matches[1];
                    
                    try {
                        if ($conn->multi_query($query)) {
                            // Vaciar resultados
                            do {
                                if ($result = $conn->store_result()) {
                                    $result->free();
                                }
                            } while ($conn->next_result());
                            
                            $tablasCreadas++;
                            echo "<div class='success'>✅ Tabla <strong>$tablaNombre</strong> creada correctamente</div>";
                        } else {
                            $error = $conn->error;
                            // Si es error de "ya existe", lo ignoramos
                            if (strpos($error, 'already exists') === false && strpos($error, 'Duplicate table') === false) {
                                $errores[] = "$tablaNombre: $error";
                                echo "<div class='error'>⚠️ Error en tabla <strong>$tablaNombre</strong>: $error</div>";
                            } else {
                                echo "<div class='info'>ℹ️ Tabla <strong>$tablaNombre</strong> ya existe</div>";
                            }
                        }
                    } catch (Exception $e) {
                        $error = $e->getMessage();
                        if (strpos($error, 'already exists') === false && strpos($error, 'Duplicate table') === false) {
                            $errores[] = "$tablaNombre: $error";
                            echo "<div class='error'>⚠️ Error en tabla <strong>$tablaNombre</strong>: $error</div>";
                        } else {
                            echo "<div class='info'>ℹ️ Tabla <strong>$tablaNombre</strong> ya existe</div>";
                        }
                    }
                }
            }
            
            $conn->close();
            
            echo "<div class='success' style='margin-top: 20px;'>";
            echo "<h3>✅ Proceso completado</h3>";
            echo "<p><strong>Tablas creadas/verificadas:</strong> $tablasCreadas</p>";
            if (!empty($errores)) {
                echo "<p><strong>Errores encontrados:</strong> " . count($errores) . "</p>";
            }
            echo "</div>";
            
            if (empty($errores)) {
                echo "<div class='success'>";
                echo "<h3>🎉 ¡Base de datos configurada correctamente!</h3>";
                echo "<p>Ahora puedes:</p>";
                echo "<ul>";
                echo "<li><a href='cliente.html' style='color: #d4608c;'>Ir a la página de Cliente</a></li>";
                echo "<li><a href='TEST_CONEXION.php' style='color: #d4608c;'>Verificar la conexión</a></li>";
                echo "</ul>";
                echo "</div>";
            }
            
        } catch (Exception $e) {
            echo "<div class='error'>";
            echo "<h3>❌ Error</h3>";
            echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
            echo "</div>";
        }
        
    } else {
        // Mostrar información y botón para crear tablas
        echo "<div class='info'>";
        echo "<h2>⚠️ Tablas de Base de Datos No Encontradas</h2>";
        echo "<p>Parece que las tablas de la base de datos no existen o no están creadas correctamente.</p>";
        echo "</div>";
        
        echo "<div class='step'>";
        echo "<h3>Paso 1: Verificar Base de Datos</h3>";
        try {
            $conn = getConnection();
            $dbName = DB_NAME;
            echo "<p>✅ Conexión a la base de datos <strong>$dbName</strong> exitosa</p>";
            
            // Verificar qué tablas existen
            $tablas = query('SHOW TABLES');
            echo "<p><strong>Tablas existentes:</strong> " . count($tablas) . "</p>";
            
            if (count($tablas) > 0) {
                echo "<ul>";
                foreach ($tablas as $tabla) {
                    $nombreTabla = array_values($tabla)[0];
                    echo "<li>$nombreTabla</li>";
                }
                echo "</ul>";
            }
            
            // Verificar si existe la tabla clientes
            $existeClientes = false;
            foreach ($tablas as $tabla) {
                if (in_array('clientes', $tabla)) {
                    $existeClientes = true;
                    break;
                }
            }
            
            if (!$existeClientes) {
                echo "<div class='error' style='margin-top: 10px;'>";
                echo "❌ La tabla <strong>clientes</strong> NO existe. Necesitas crear las tablas.";
                echo "</div>";
            } else {
                echo "<div class='success' style='margin-top: 10px;'>";
                echo "✅ La tabla <strong>clientes</strong> existe.";
                echo "</div>";
            }
            
            $conn->close();
            
        } catch (Exception $e) {
            echo "<div class='error'>";
            echo "<p>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p><strong>Solución:</strong></p>";
            echo "<ol>";
            echo "<li>Abre XAMPP Control Panel</li>";
            echo "<li>Inicia MySQL</li>";
            echo "<li>Verifica que la base de datos 'nikavida_tattoo' exista en phpMyAdmin</li>";
            echo "<li>Si no existe, créala desde phpMyAdmin</li>";
            echo "</ol>";
            echo "</div>";
        }
        echo "</div>";
        
        if (file_exists(__DIR__ . '/database/schema.sql')) {
            echo "<div class='step'>";
            echo "<h3>Paso 2: Crear Tablas Automáticamente</h3>";
            echo "<p>Haz clic en el botón para crear todas las tablas necesarias:</p>";
            echo "<form method='POST'>";
            echo "<button type='submit' name='crear_tablas'>🚀 Crear Todas las Tablas</button>";
            echo "</form>";
            echo "</div>";
        } else {
            echo "<div class='error'>";
            echo "<p>❌ No se encontró el archivo database/schema.sql</p>";
            echo "</div>";
        }
        
        echo "<div class='step'>";
        echo "<h3>Paso 3: Verificar</h3>";
        echo "<p>Después de crear las tablas, verifica que todo funcione:</p>";
        echo "<ul>";
        echo "<li><a href='TEST_CONEXION.php' style='color: #d4608c;'>Probar Conexión</a></li>";
        echo "<li><a href='cliente.html' style='color: #d4608c;'>Intentar Registrarse</a></li>";
        echo "</ul>";
        echo "</div>";
    }
    ?>
</body>
</html>

