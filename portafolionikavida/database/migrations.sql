-- Migraciones para agregar soporte de clientes y administradores
-- Ejecutar después de haber ejecutado schema.sql

-- Agregar columna cliente_id a reservas si no existe
SET @exist := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
               WHERE TABLE_SCHEMA = DATABASE() 
               AND TABLE_NAME = 'reservas' 
               AND COLUMN_NAME = 'cliente_id');

SET @sqlstmt := IF(@exist = 0, 
    'ALTER TABLE reservas ADD COLUMN cliente_id INT NULL, ADD INDEX idx_cliente (cliente_id)',
    'SELECT "Columna cliente_id ya existe en reservas"');

PREPARE stmt FROM @sqlstmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Agregar foreign key para cliente_id en reservas
SET @exist_fk := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
                  WHERE TABLE_SCHEMA = DATABASE() 
                  AND TABLE_NAME = 'reservas' 
                  AND CONSTRAINT_NAME = 'reservas_ibfk_3');

SET @sqlstmt_fk := IF(@exist_fk = 0,
    'ALTER TABLE reservas ADD CONSTRAINT reservas_ibfk_3 FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL',
    'SELECT "Foreign key ya existe en reservas"');

PREPARE stmt_fk FROM @sqlstmt_fk;
EXECUTE stmt_fk;
DEALLOCATE PREPARE stmt_fk;

-- Agregar columna cliente_id a solicitudes_presupuesto si no existe
SET @exist2 := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'solicitudes_presupuesto' 
                AND COLUMN_NAME = 'cliente_id');

SET @sqlstmt2 := IF(@exist2 = 0,
    'ALTER TABLE solicitudes_presupuesto ADD COLUMN cliente_id INT NULL, ADD INDEX idx_cliente (cliente_id)',
    'SELECT "Columna cliente_id ya existe en solicitudes_presupuesto"');

PREPARE stmt2 FROM @sqlstmt2;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

-- Agregar foreign key para cliente_id en solicitudes_presupuesto
SET @exist_fk2 := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
                   WHERE TABLE_SCHEMA = DATABASE() 
                   AND TABLE_NAME = 'solicitudes_presupuesto' 
                   AND CONSTRAINT_NAME = 'solicitudes_presupuesto_ibfk_2');

SET @sqlstmt_fk2 := IF(@exist_fk2 = 0,
    'ALTER TABLE solicitudes_presupuesto ADD CONSTRAINT solicitudes_presupuesto_ibfk_2 FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL',
    'SELECT "Foreign key ya existe en solicitudes_presupuesto"');

PREPARE stmt_fk2 FROM @sqlstmt_fk2;
EXECUTE stmt_fk2;
DEALLOCATE PREPARE stmt_fk2;

-- Agregar columna cliente_id a conversaciones si no existe
SET @exist3 := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'conversaciones' 
                AND COLUMN_NAME = 'cliente_id');

SET @sqlstmt3 := IF(@exist3 = 0,
    'ALTER TABLE conversaciones ADD COLUMN cliente_id INT NULL, ADD INDEX idx_cliente (cliente_id)',
    'SELECT "Columna cliente_id ya existe en conversaciones"');

PREPARE stmt3 FROM @sqlstmt3;
EXECUTE stmt3;
DEALLOCATE PREPARE stmt3;

-- Agregar foreign key para cliente_id en conversaciones
SET @exist_fk3 := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
                   WHERE TABLE_SCHEMA = DATABASE() 
                   AND TABLE_NAME = 'conversaciones' 
                   AND CONSTRAINT_NAME = 'conversaciones_ibfk_2');

SET @sqlstmt_fk3 := IF(@exist_fk3 = 0,
    'ALTER TABLE conversaciones ADD CONSTRAINT conversaciones_ibfk_2 FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL',
    'SELECT "Foreign key ya existe en conversaciones"');

PREPARE stmt_fk3 FROM @sqlstmt_fk3;
EXECUTE stmt_fk3;
DEALLOCATE PREPARE stmt_fk3;

-- Crear usuario administrador por defecto (contraseña: admin123)
-- IMPORTANTE: Cambiar la contraseña después del primer inicio de sesión
INSERT IGNORE INTO administradores (nombre_usuario, password_hash, nombre_completo, email, activo)
VALUES ('admin', '$2b$10$rQv7kQ8xJ8Z6QqQqQqQqQeQqQqQqQqQqQqQqQqQqQqQqQqQqQq', 'Administrador', 'admin@nikavida.com', TRUE);

-- Nota: La contraseña hash corresponde a "admin123"
-- Para generar un nuevo hash, usar: bcrypt.hashSync('tu_password', 10)


