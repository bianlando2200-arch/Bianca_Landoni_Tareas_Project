<?php
// Reactiva una cuenta archivada. Sólo POST, rol admin y token CSRF.
// No cambia contraseña, correo ni rol; las restricciones UNIQUE siguen activas.
session_start();

if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_rol'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Acceso denegado.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}

require_once __DIR__ . '/conexion.php';

$token = $_POST['csrf'] ?? '';
if (empty($_SESSION['csrf']) || !is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
    http_response_code(400);
    exit('Solicitud inválida.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    http_response_code(400);
    exit('Identificador inválido.');
}

try {
    $sql = 'UPDATE usuarios
            SET archivado_en = NULL
            WHERE id = :id
            AND archivado_en IS NOT NULL';
    $stmt = $conexion->prepare($sql);
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() === 1) {
        $_SESSION['flash'] = ['tipo' => 'ok', 'texto' => 'Usuario reactivado correctamente.'];
    } else {
        $_SESSION['flash'] = ['tipo' => 'error', 'texto' => 'El usuario no existe o ya estaba activo.'];
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    $_SESSION['flash'] = ['tipo' => 'error', 'texto' => 'No se pudo reactivar el usuario.'];
}

header('Location: usuarios_archivados.php');
exit;
