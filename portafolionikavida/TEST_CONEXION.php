<?php
// Archivo para probar la conexión a la base de datos
require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test de Conexión - Nikavida Tattoo</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #1a0d13;
            color: #f5e6ed;
        }
        .success {
            background: rgba(76, 175, 80, 0.2);
            border: 2px solid rgba(76, 175, 80, 0.5);
            color: #81c784;
            padding: 20px;
            border-radius: 10px;
            margin: 10px 0;
        }
        .error {
            background: rgba(244, 67, 54, 0.2);
            border: 2px solid rgba(244, 67, 54, 0.5);
            color: #e57373;
            padding: 20px;
            border-radius: 10px;
            margin: 10px 0;
        }
        h1 {
            color: #d4608c;
        }
        pre {
            background: rgba(0, 0, 0, 0.3);
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <h1>🔍 Test de Conexión - Base de Datos</h1>
    
    <?php
    echo "<h2>1. Verificando archivo de configuración...</h2>";
    if (file_exists('config/database.php')) {
        echo "<div class='success'>✅ Archivo config/database.php existe</div>";
    } else {
        echo "<div class='error'>❌ Archivo config/database.php NO existe</div>";
        exit;
    }
    
    echo "<h2>2. Intentando conectar a la base de datos...</h2>";
    try {
        $conn = getConnection();
        echo "<div class='success'>✅ Conexión a MySQL exitosa</div>";
        
        echo "<h2>3. Verificando base de datos...</h2>";
        $db = query('SELECT DATABASE() as db');
        echo "<div class='success'>✅ Base de datos: " . ($db[0]['db'] ?? 'No seleccionada') . "</div>";
        
        echo "<h2>4. Verificando tablas...</h2>";
        $tables = query('SHOW TABLES');
        echo "<div class='success'>✅ Tablas encontradas: " . count($tables) . "</div>";
        
        if (count($tables) > 0) {
            echo "<h3>Lista de tablas:</h3><ul>";
            foreach ($tables as $table) {
                $tableName = array_values($table)[0];
                echo "<li>$tableName</li>";
            }
            echo "</ul>";
        }
        
        echo "<h2>5. Verificando tabla de clientes...</h2>";
        $clientes = query('SELECT COUNT(*) as total FROM clientes');
        echo "<div class='success'>✅ Tabla clientes existe. Total registros: " . $clientes[0]['total'] . "</div>";
        
        echo "<h2>✅ Todo está funcionando correctamente!</h2>";
        echo "<p>Puedes usar el sistema normalmente.</p>";
        
    } catch (Exception $e) {
        echo "<div class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
        echo "<h3>Posibles soluciones:</h3>";
        echo "<ul>";
        echo "<li>Verifica que MySQL esté corriendo en XAMPP</li>";
        echo "<li>Verifica que la base de datos 'nikavida_tattoo' exista</li>";
        echo "<li>Verifica las credenciales en config/database.php</li>";
        echo "</ul>";
    }
    ?>
    
    <h2>🔗 Enlaces</h2>
    <ul>
        <li><a href="cliente.html" style="color: #d4608c;">Página de Cliente</a></li>
        <li><a href="admin-login.html" style="color: #d4608c;">Login de Administrador</a></li>
        <li><a href="index v3.html" style="color: #d4608c;">Página Principal</a></li>
    </ul>
</body>
</html>


