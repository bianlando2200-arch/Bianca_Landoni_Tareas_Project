<?php
// Sirve una imagen guardada como BLOB: ver_imagen.php?id=3
require_once __DIR__ . '/conexion.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id < 1) {
    http_response_code(400);
    exit('Solicitud inválida.');
}

try {
    $stmt = $conexion->prepare(
        'SELECT imagen_tipo, imagen_blob FROM productos
         WHERE id = :id AND imagen_blob IS NOT NULL
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $fila = $stmt->fetch();
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudo obtener la imagen.');
}

if ($fila === false) {
    http_response_code(404);
    exit('Imagen no encontrada.');
}

// Sólo se aceptan tipos de la lista blanca
$tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
if (!in_array($fila['imagen_tipo'], $tiposPermitidos, true)) {
    http_response_code(415);
    exit('Tipo de imagen no permitido.');
}

header('Content-Type: ' . $fila['imagen_tipo']);
header('Content-Length: ' . strlen($fila['imagen_blob']));
header('X-Content-Type-Options: nosniff');

echo $fila['imagen_blob'];
