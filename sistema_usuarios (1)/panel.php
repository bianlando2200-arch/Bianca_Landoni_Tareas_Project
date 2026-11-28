<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/conexion.php';

try {
    $stmt = $conexion->prepare(
        'SELECT nombre, apellido, dni, email, rol, creado_en
         FROM usuarios
         WHERE id = :id AND archivado_en IS NULL
         LIMIT 1'
    );
    $stmt->execute(['id' => $_SESSION['usuario_id']]);
    $perfil = $stmt->fetch();
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudo cargar el perfil.');
}

if ($perfil === false) {
    header('Location: cerrar_sesion.php');
    exit;
}

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi panel</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
<main class="tarjeta">
    <h1>Hola, <?= e($perfil['nombre']) ?></h1>
    <p>Este es tu perfil.</p>

    <table>
        <tbody>
            <tr><th>Nombre</th><td><?= e($perfil['nombre']) ?></td></tr>
            <tr><th>Apellido</th><td><?= e($perfil['apellido']) ?></td></tr>
            <tr><th>DNI</th><td><?= e($perfil['dni']) ?></td></tr>
            <tr><th>Correo</th><td><?= e($perfil['email']) ?></td></tr>
            <tr><th>Rol</th><td><?= e($perfil['rol']) ?></td></tr>
            <tr><th>Alta</th><td><?= e($perfil['creado_en']) ?></td></tr>
        </tbody>
    </table>

    <?php if ($perfil['rol'] === 'admin'): ?>
        <p class="enlace"><a href="admin_usuarios.php">Ir al panel administrativo</a></p>
    <?php endif; ?>

    <p class="enlace"><a href="cerrar_sesion.php">Cerrar sesión</a></p>
</main>
</body>
</html>
