-- Base de datos para sistema de reservas y contratación de servicios
-- Nikavida Tattoo Studio

-- Tabla de Artistas/Tatuadores
CREATE TABLE IF NOT EXISTS artistas (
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
);

-- Tabla de Tipos de Servicios
CREATE TABLE IF NOT EXISTS servicios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    precio_base DECIMAL(10, 2),
    activo BOOLEAN DEFAULT TRUE,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Horarios Disponibles (para cada artista)
CREATE TABLE IF NOT EXISTS horarios_disponibles (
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
);

-- Tabla de Reservas/Citas
CREATE TABLE IF NOT EXISTS reservas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    artista_id INT,
    servicio_id INT,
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
);

-- Tabla de Solicitudes de Presupuesto/Contratación
CREATE TABLE IF NOT EXISTS solicitudes_presupuesto (
    id INT PRIMARY KEY AUTO_INCREMENT,
    artista_id INT,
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
);

-- Tabla de Archivos/Imágenes de Referencia
CREATE TABLE IF NOT EXISTS archivos_referencia (
    id INT PRIMARY KEY AUTO_INCREMENT,
    solicitud_id INT,
    reserva_id INT,
    nombre_archivo VARCHAR(255) NOT NULL,
    ruta_archivo VARCHAR(500) NOT NULL,
    tipo_archivo VARCHAR(50),
    tamanio_bytes INT,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (solicitud_id) REFERENCES solicitudes_presupuesto(id) ON DELETE CASCADE,
    FOREIGN KEY (reserva_id) REFERENCES reservas(id) ON DELETE CASCADE
);

-- Tabla de Configuración del Sistema
CREATE TABLE IF NOT EXISTS configuracion (
    id INT PRIMARY KEY AUTO_INCREMENT,
    clave VARCHAR(100) UNIQUE NOT NULL,
    valor TEXT,
    descripcion TEXT,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabla de Conversaciones (Sistema de Mensajería)
CREATE TABLE IF NOT EXISTS conversaciones (
    id INT PRIMARY KEY AUTO_INCREMENT,
    artista_id INT NOT NULL,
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
);

-- Tabla de Mensajes (Mensajería tipo Chat)
CREATE TABLE IF NOT EXISTS mensajes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    conversacion_id INT NOT NULL,
    enviado_por ENUM('cliente', 'artista') NOT NULL,
    mensaje TEXT NOT NULL,
    leido BOOLEAN DEFAULT FALSE,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversacion_id) REFERENCES conversaciones(id) ON DELETE CASCADE,
    INDEX idx_conversacion (conversacion_id),
    INDEX idx_creado (creado_en)
);

-- Tabla de Contenido Multimedia (Gestión de Imágenes, Videos, Galería)
CREATE TABLE IF NOT EXISTS contenido_multimedia (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tipo ENUM('imagen', 'video') NOT NULL,
    categoria ENUM('galeria', 'destacado', 'banner', 'general') DEFAULT 'general',
    titulo VARCHAR(255),
    descripcion TEXT,
    ruta_archivo VARCHAR(500) NOT NULL,
    url_externa VARCHAR(500),
    orden INT DEFAULT 0,
    activo BOOLEAN DEFAULT TRUE,
    archivado BOOLEAN DEFAULT FALSE,
    metadata JSON,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tipo (tipo),
    INDEX idx_categoria (categoria),
    INDEX idx_activo (activo),
    INDEX idx_orden (orden)
);

-- Insertar datos iniciales

-- Insertar artista por defecto (solo si no existe)
INSERT IGNORE INTO artistas (id, nombre, especialidad, email, activo) 
VALUES (1, 'Nikavida', 'Línea fina, relleno, personalizado', 'contacto@nikavida.com', TRUE);

-- Insertar tipos de servicios (solo si no existen)
INSERT IGNORE INTO servicios (nombre, descripcion, activo) VALUES
('Línea Fina', 'Diseños lineales y minimalistas', TRUE),
('Relleno', 'Tatuajes con sombras y rellenos', TRUE),
('Personalizado', 'Diseños únicos y personalizados', TRUE),
('Retoque', 'Retoques y mejoras de tatuajes existentes', TRUE);

-- Insertar configuración inicial (solo si no existe)
INSERT IGNORE INTO configuracion (clave, valor, descripcion) VALUES
('horario_apertura', '10:00', 'Hora de apertura del estudio'),
('horario_cierre', '20:00', 'Hora de cierre del estudio'),
('duracion_cita_default', '120', 'Duración por defecto de una cita en minutos'),
('antelacion_minima_reserva', '24', 'Horas mínimas de antelación para reservar'),
('recordatorio_horas_antes', '24', 'Horas antes de la cita para enviar recordatorio');

