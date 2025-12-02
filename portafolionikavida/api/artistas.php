<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        exit;
    }

    $id = $_GET['id'] ?? null;

    if ($id) {
        $artista = queryOne(
            'SELECT id, nombre, especialidad, email, telefono FROM artistas WHERE id = ? AND activo = TRUE',
            [$id]
        );

        if (!$artista) {
            http_response_code(404);
            echo json_encode(['error' => 'Artista no encontrado']);
            exit;
        }

        echo json_encode($artista);
    } else {
        $artistas = query(
            'SELECT id, nombre, especialidad, email, telefono FROM artistas WHERE activo = TRUE ORDER BY nombre ASC'
        );
        echo json_encode($artistas);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>


