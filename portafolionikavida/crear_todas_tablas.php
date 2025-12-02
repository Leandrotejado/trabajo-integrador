<?php
// Script completo para crear todas las tablas necesarias
require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear Todas las Tablas</title>
    <style>
        body { font-family: Arial; max-width: 900px; margin: 50px auto; padding: 20px; background: #1a0d13; color: #f5e6ed; }
        .success { background: rgba(76, 175, 80, 0.2); border: 2px solid #4caf50; color: #81c784; padding: 15px; border-radius: 10px; margin: 10px 0; }
        .error { background: rgba(244, 67, 54, 0.2); border: 2px solid #f44336; color: #e57373; padding: 15px; border-radius: 10px; margin: 10px 0; }
        h1 { color: #d4608c; }
        button { background: #d4608c; color: white; border: none; padding: 15px 30px; border-radius: 8px; cursor: pointer; font-size: 18px; margin: 10px 0; }
    </style>
</head>
<body>
    <h1>🔧 Crear Todas las Tablas de la Base de Datos</h1>
    
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_todas'])) {
        try {
            $conn = getConnection();
            
            echo "<h2>Creando tablas...</h2>";
            
            // Array con todas las tablas a crear
            $tablas = [
                'artistas' => "CREATE TABLE IF NOT EXISTS artistas (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    nombre VARCHAR(100) NOT NULL,
                    especialidad TEXT,
                    email VARCHAR(255),
                    telefono VARCHAR(20),
                    activo BOOLEAN DEFAULT TRUE,
                    horario_inicio TIME DEFAULT '10:00:00',
                    horario_fin TIME DEFAULT '20:00:00',
                    duracion_cita_minutos INT DEFAULT 120,
                    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )",
                
                'servicios' => "CREATE TABLE IF NOT EXISTS servicios (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    nombre VARCHAR(100) NOT NULL,
                    descripcion TEXT,
                    precio_base DECIMAL(10, 2),
                    activo BOOLEAN DEFAULT TRUE,
                    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )",
                
                'horarios_disponibles' => "CREATE TABLE IF NOT EXISTS horarios_disponibles (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    artista_id INT NOT NULL,
                    fecha DATE NOT NULL,
                    hora_inicio TIME NOT NULL,
                    hora_fin TIME NOT NULL,
                    disponible BOOLEAN DEFAULT TRUE,
                    bloqueado BOOLEAN DEFAULT FALSE,
                    motivo_bloqueo TEXT,
                    FOREIGN KEY (artista_id) REFERENCES artistas(id) ON DELETE CASCADE,
                    UNIQUE KEY unique_horario (artista_id, fecha, hora_inicio)
                )",
                
                'reservas' => "CREATE TABLE IF NOT EXISTS reservas (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    artista_id INT,
                    servicio_id INT,
                    cliente_id INT NULL,
                    cliente_nombre VARCHAR(100) NOT NULL,
                    cliente_email VARCHAR(255),
                    cliente_telefono VARCHAR(20) NOT NULL,
                    cliente_instagram VARCHAR(100),
                    fecha_cita DATE NOT NULL,
                    hora_cita TIME NOT NULL,
                    duracion_minutos INT DEFAULT 120,
                    descripcion_tatuaje TEXT,
                    zona_cuerpo VARCHAR(100),
                    tamano_estimado VARCHAR(50),
                    estado ENUM('pendiente', 'confirmada', 'completada', 'cancelada', 'no_asistio') DEFAULT 'pendiente',
                    notas TEXT,
                    precio_estimado DECIMAL(10, 2),
                    recordatorio_enviado BOOLEAN DEFAULT FALSE,
                    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (artista_id) REFERENCES artistas(id) ON DELETE SET NULL,
                    FOREIGN KEY (servicio_id) REFERENCES servicios(id) ON DELETE SET NULL,
                    INDEX idx_fecha_hora (fecha_cita, hora_cita),
                    INDEX idx_estado (estado)
                )",
                
                'solicitudes_presupuesto' => "CREATE TABLE IF NOT EXISTS solicitudes_presupuesto (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    artista_id INT,
                    cliente_id INT NULL,
                    cliente_nombre VARCHAR(100) NOT NULL,
                    cliente_email VARCHAR(255) NOT NULL,
                    cliente_telefono VARCHAR(20) NOT NULL,
                    cliente_instagram VARCHAR(100),
                    tipo_servicio VARCHAR(100),
                    descripcion_detallada TEXT NOT NULL,
                    zona_cuerpo VARCHAR(100),
                    tamano_estimado VARCHAR(50),
                    referencia_imagen_url TEXT,
                    presupuesto_estimado_cliente DECIMAL(10, 2),
                    fecha_deseada DATE,
                    dia_semana_preferido ENUM('lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'),
                    mes_preferido VARCHAR(20),
                    horarios_preferidos TEXT,
                    estado ENUM('nueva', 'en_revision', 'presupuesto_enviado', 'aceptada', 'rechazada', 'convertida_reserva') DEFAULT 'nueva',
                    respuesta TEXT,
                    presupuesto_final DECIMAL(10, 2),
                    reserva_id INT,
                    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (artista_id) REFERENCES artistas(id) ON DELETE SET NULL,
                    FOREIGN KEY (reserva_id) REFERENCES reservas(id) ON DELETE SET NULL,
                    INDEX idx_estado (estado),
                    INDEX idx_fecha_deseada (fecha_deseada)
                )",
                
                'conversaciones' => "CREATE TABLE IF NOT EXISTS conversaciones (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    artista_id INT NOT NULL,
                    cliente_id INT NULL,
                    cliente_nombre VARCHAR(100) NOT NULL,
                    cliente_email VARCHAR(255),
                    cliente_telefono VARCHAR(20),
                    cliente_instagram VARCHAR(100),
                    tipo ENUM('consulta', 'presupuesto', 'reserva') DEFAULT 'consulta',
                    asunto VARCHAR(255),
                    estado ENUM('abierta', 'cerrada', 'archivada') DEFAULT 'abierta',
                    ultimo_mensaje_at TIMESTAMP,
                    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (artista_id) REFERENCES artistas(id) ON DELETE CASCADE,
                    INDEX idx_artista (artista_id),
                    INDEX idx_estado (estado),
                    INDEX idx_ultimo_mensaje (ultimo_mensaje_at)
                )",
                
                'mensajes' => "CREATE TABLE IF NOT EXISTS mensajes (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    conversacion_id INT NOT NULL,
                    enviado_por ENUM('cliente', 'artista') NOT NULL,
                    mensaje TEXT NOT NULL,
                    leido BOOLEAN DEFAULT FALSE,
                    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (conversacion_id) REFERENCES conversaciones(id) ON DELETE CASCADE,
                    INDEX idx_conversacion (conversacion_id),
                    INDEX idx_creado (creado_en)
                )",
                
                'clientes' => "CREATE TABLE IF NOT EXISTS clientes (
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
                )",
                
                'administradores' => "CREATE TABLE IF NOT EXISTS administradores (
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
                )",
                
                'disenos_venta' => "CREATE TABLE IF NOT EXISTS disenos_venta (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    titulo VARCHAR(255) NOT NULL,
                    descripcion TEXT,
                    imagen_ruta VARCHAR(500) NOT NULL,
                    precio DECIMAL(10, 2) NOT NULL,
                    activo BOOLEAN DEFAULT TRUE,
                    orden INT DEFAULT 0,
                    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_activo (activo),
                    INDEX idx_orden (orden)
                )",
                
                'configuracion' => "CREATE TABLE IF NOT EXISTS configuracion (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    clave VARCHAR(100) UNIQUE NOT NULL,
                    valor TEXT,
                    descripcion TEXT,
                    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )"
            ];
            
            $creadas = 0;
            $errores = [];
            
            // Crear tablas en orden (respetando dependencias)
            $orden = ['artistas', 'servicios', 'horarios_disponibles', 'reservas', 'solicitudes_presupuesto', 
                     'clientes', 'conversaciones', 'mensajes', 'administradores', 'disenos_venta', 'configuracion'];
            
            foreach ($orden as $tablaNombre) {
                if (!isset($tablas[$tablaNombre])) continue;
                
                try {
                    $sql = $tablas[$tablaNombre];
                    if ($conn->query($sql)) {
                        $creadas++;
                        echo "<div class='success'>✅ Tabla <strong>$tablaNombre</strong> creada</div>";
                    } else {
                        $error = $conn->error;
                        if (strpos($error, 'already exists') === false) {
                            $errores[] = "$tablaNombre: $error";
                            echo "<div class='error'>⚠️ Error en $tablaNombre: $error</div>";
                        } else {
                            echo "<div class='success'>ℹ️ Tabla <strong>$tablaNombre</strong> ya existe</div>";
                        }
                    }
                } catch (Exception $e) {
                    $error = $e->getMessage();
                    if (strpos($error, 'already exists') === false) {
                        $errores[] = "$tablaNombre: $error";
                        echo "<div class='error'>⚠️ Error en $tablaNombre: $error</div>";
                    }
                }
            }
            
            // Agregar columnas cliente_id si no existen
            $alterTables = [
                "ALTER TABLE reservas ADD COLUMN cliente_id INT NULL",
                "ALTER TABLE solicitudes_presupuesto ADD COLUMN cliente_id INT NULL",
                "ALTER TABLE conversaciones ADD COLUMN cliente_id INT NULL"
            ];
            
            foreach ($alterTables as $alterSql) {
                try {
                    $conn->query($alterSql);
                } catch (Exception $e) {
                    // Ignorar errores de columna ya existe
                }
            }
            
            // Agregar foreign keys si no existen
            try {
                $conn->query("ALTER TABLE reservas ADD FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL");
            } catch (Exception $e) {
                // Ignorar si ya existe
            }
            
            try {
                $conn->query("ALTER TABLE solicitudes_presupuesto ADD FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL");
            } catch (Exception $e) {
                // Ignorar si ya existe
            }
            
            try {
                $conn->query("ALTER TABLE conversaciones ADD FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL");
            } catch (Exception $e) {
                // Ignorar si ya existe
            }
            
            // Insertar datos iniciales
            $conn->query("INSERT IGNORE INTO artistas (id, nombre, especialidad, email, activo) VALUES (1, 'Nikavida', 'Línea fina, relleno, personalizado', 'contacto@nikavida.com', TRUE)");
            $conn->query("INSERT IGNORE INTO servicios (nombre, descripcion, activo) VALUES ('Línea Fina', 'Diseños lineales y minimalistas', TRUE), ('Relleno', 'Tatuajes con sombras y rellenos', TRUE), ('Personalizado', 'Diseños únicos y personalizados', TRUE)");
            
            $conn->close();
            
            echo "<div class='success' style='margin-top: 20px;'>";
            echo "<h3>✅ Proceso Completado</h3>";
            echo "<p><strong>Tablas creadas/verificadas:</strong> $creadas</p>";
            if (empty($errores)) {
                echo "<p>🎉 ¡Todas las tablas fueron creadas correctamente!</p>";
                echo "<p><a href='cliente.html' style='color: #d4608c; font-weight: bold; font-size: 18px;'>➡️ Intentar Registrarse Ahora</a></p>";
            }
            echo "</div>";
            
        } catch (Exception $e) {
            echo "<div class='error'>";
            echo "<h3>❌ Error General</h3>";
            echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
            echo "</div>";
        }
    } else {
        echo "<div style='padding: 20px; background: rgba(26,13,19,0.5); border-radius: 10px; margin: 20px 0;'>";
        echo "<h3>🚀 Crear Todas las Tablas</h3>";
        echo "<p>Este script creará todas las tablas necesarias para el sistema.</p>";
        echo "<form method='POST'>";
        echo "<button type='submit' name='crear_todas'>⚡ Crear Todas las Tablas</button>";
        echo "</form>";
        echo "</div>";
    }
    ?>
</body>
</html>

