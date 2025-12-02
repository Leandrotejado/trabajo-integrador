<?php
// Script para subir imágenes de referencia
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Directorio para almacenar imágenes
$uploadDir = __DIR__ . '/../uploads/referencias/';

// Crear directorio si no existe
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['imagen'])) {
    $file = $_FILES['imagen'];
    
    // Validar que sea JPG
    $allowedTypes = ['image/jpeg', 'image/jpg'];
    if (!in_array($file['type'], $allowedTypes)) {
        http_response_code(400);
        echo json_encode(['error' => 'Solo se permiten archivos JPG']);
        exit;
    }
    
    // Validar tamaño (máximo 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(['error' => 'El archivo es demasiado grande. Máximo 5MB']);
        exit;
    }
    
    // Generar nombre único
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = uniqid('ref_', true) . '.' . $extension;
    $filePath = $uploadDir . $fileName;
    
    // Mover archivo
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        // URL relativa
        $url = '/portafolionikavida/uploads/referencias/' . $fileName;
        
        echo json_encode([
            'success' => true,
            'url' => $url,
            'filename' => $fileName
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Error al subir el archivo']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'No se recibió ningún archivo']);
}
?>

