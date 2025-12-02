<?php
/**
 * Script de instalación rápida - Crea la tabla clientes automáticamente
 * Solo ejecuta este archivo una vez en tu navegador
 */

require_once 'config/database.php';

// Intentar crear la tabla automáticamente si no existe
try {
    $conn = getConnection();
    
    // Verificar si existe
    $result = $conn->query("SHOW TABLES LIKE 'clientes'");
    
    if ($result->num_rows == 0) {
        // Crear la tabla
        $sql = "CREATE TABLE clientes (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        if ($conn->query($sql)) {
            // Redirigir a página de éxito
            header('Location: crear_tabla_clientes.php?creado=1');
            exit;
        } else {
            throw new Exception($conn->error);
        }
    }
    
    $conn->close();
    
} catch (Exception $e) {
    // Mostrar error
    header('Content-Type: text/html; charset=utf-8');
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Error</title></head><body>";
    echo "<h1>Error</h1>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><a href='verificar_y_crear_tablas.php'>Ir a verificación manual</a></p>";
    echo "</body></html>";
    exit;
}

// Si llegamos aquí, la tabla ya existe o se creó correctamente
header('Location: verificar_y_crear_tablas.php');
exit;
?>

