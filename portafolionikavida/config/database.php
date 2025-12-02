<?php
// Configuración de Base de Datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'nikavida_tattoo');
define('DB_PORT', 3306);

// Función para obtener conexión a la base de datos
function getConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT);
        
        if ($conn->connect_error) {
            throw new Exception("Error de conexión: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8mb4");
        return $conn;
    } catch (Exception $e) {
        error_log("Error en conexión a base de datos: " . $e->getMessage());
        throw $e;
    }
}

// Función para ejecutar queries con preparación
function query($sql, $params = []) {
    $conn = getConnection();
    
    try {
        if (empty($params)) {
            $result = $conn->query($sql);
            if ($result === false) {
                throw new Exception("Error en query: " . $conn->error);
            }
            
            // Si es un SELECT, devolver array de resultados
            if (strpos(strtoupper(trim($sql)), 'SELECT') === 0 || strpos(strtoupper(trim($sql)), 'SHOW') === 0) {
                $data = [];
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $data[] = $row;
                    }
                }
                $conn->close();
                return $data;
            }
            
            // Para INSERT, UPDATE, DELETE sin parámetros
            if (strpos(strtoupper(trim($sql)), 'INSERT') === 0 || 
                strpos(strtoupper(trim($sql)), 'UPDATE') === 0 || 
                strpos(strtoupper(trim($sql)), 'DELETE') === 0) {
                $insertId = $conn->insert_id;
                $affectedRows = $conn->affected_rows;
                $conn->close();
                return [
                    'insert_id' => $insertId,
                    'affected_rows' => $affectedRows
                ];
            }
            
            $conn->close();
            return $result;
        }
        
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            throw new Exception("Error preparando statement: " . $conn->error);
        }
        
        if (!empty($params)) {
            $types = '';
            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= 'i';
                } elseif (is_float($param)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        // Si es un INSERT, UPDATE o DELETE, devolver el resultado
        if (strpos(strtoupper(trim($sql)), 'INSERT') === 0 || 
            strpos(strtoupper(trim($sql)), 'UPDATE') === 0 || 
            strpos(strtoupper(trim($sql)), 'DELETE') === 0) {
            $insertId = $conn->insert_id;
            $affectedRows = $stmt->affected_rows;
            $stmt->close();
            $conn->close();
            return [
                'insert_id' => $insertId,
                'affected_rows' => $affectedRows
            ];
        }
        
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
        
        $stmt->close();
        $conn->close();
        return $data;
        
    } catch (Exception $e) {
        $conn->close();
        error_log("Error ejecutando query: " . $e->getMessage());
        throw $e;
    }
}

// Función para obtener un solo registro
function queryOne($sql, $params = []) {
    $result = query($sql, $params);
    return !empty($result) ? $result[0] : null;
}

// Función para probar la conexión
function testConnection() {
    try {
        $conn = getConnection();
        $conn->close();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>

