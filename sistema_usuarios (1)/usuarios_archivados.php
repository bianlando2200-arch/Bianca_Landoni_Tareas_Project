<?php

session_start();

if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_rol'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Acceso denegado.');
}

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/escapar.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

try {
    $sql = 'SELECT id, nombre, apellido,
                   dni, email, archivado_en
            FROM usuarios
            WHERE archivado_en IS NOT NULL
            ORDER BY archivado_en DESC';
    $archivados = $conexion->query($sql)->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudieron consultar los usuarios archivados.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios archivados</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
<main class="tarjeta ancha">
    <h1>Usuarios archivados (<?= count($archivados) ?>)</h1>
    <p><a href="admin_usuarios.php">Volver a usuarios activos</a> ·
       <a href="cerrar_sesion.php">Cerrar sesión</a></p>

    <?php if ($flash !== null): ?>
        <p class="<?= ($flash['tipo'] ?? '') === 'ok' ? 'ok' : 'errores' ?>"><?= escapar($flash['texto'] ?? '') ?></p>
    <?php endif; ?>

    <?php if (empty($archivados)): ?>
        <p>No hay usuarios archivados.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Nombre</th><th>Apellido</th><th>DNI</th>
                    <th>Correo</th><th>Archivado el</th><th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($archivados as $u): ?>
                    <tr>
                        <td><?= escapar((string)$u['id']) ?></td>
                        <td><?= escapar($u['nombre']) ?></td>
                        <td><?= escapar($u['apellido']) ?></td>
                        <td><?= escapar($u['dni']) ?></td>
                        <td><?= escapar($u['email']) ?></td>
                        <td><?= escapar($u['archivado_en']) ?></td>
                        <td class="acciones">
                            <form action="reactivar_usuario.php" method="POST">
                                <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button type="submit">Reactivar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>
</body>
</html>
