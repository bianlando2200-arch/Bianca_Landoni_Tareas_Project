<?php
require_once __DIR__ . '/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: productos.php');
    exit;
}

$nombre = trim($_POST['nombre'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');

if ($nombre === '' || mb_strlen($nombre) > 120) {
    exit('El nombre es obligatorio (máximo 120 caracteres)');
}

if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
    exit('No se recibió imagen');
}

$maximoBytes = 2 * 1024 * 1024;
if ($_FILES['imagen']['size'] > $maximoBytes) {
    exit('Máximo 2 MB');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$tipoReal = $finfo->file($_FILES['imagen']['tmp_name']);

$tiposPermitidos = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

if (!isset($tiposPermitidos[$tipoReal])) {
    exit('Formato no permitido');
}

$extension = $tiposPermitidos[$tipoReal];

$nombreArchivo = bin2hex(random_bytes(16)) . ".$extension";

$carpetaDestino = __DIR__ . '/uploads/productos/';
if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $carpetaDestino . $nombreArchivo)) {
    exit('No se pudo guardar la imagen');
}

$rutaRelativa = 'uploads/productos/' . $nombreArchivo;

try {
    $sql = 'INSERT INTO productos (nombre, descripcion, imagen)
            VALUES (:nombre, :descripcion, :imagen)';
    $stmt = $conexion->prepare($sql);
    $stmt->execute([
        'nombre'      => $nombre,
        'descripcion' => $descripcion,
        'imagen'      => $rutaRelativa,
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudo guardar el producto');
}

header('Location: productos.php');
exit;
