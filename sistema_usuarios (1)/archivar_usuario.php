<?php
// Borrado lógico: marca la fecha en archivado_en y conserva el registro.
// GET sólo muestra la confirmación; el archivado se ejecuta únicamente por POST.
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

$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';

$id = filter_input($esPost ? INPUT_POST : INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    http_response_code(400);
    exit('Identificador inválido.');
}

// Un administrador no puede archivarse a sí mismo (quedaría sin acceso)
if ($id === (int)$_SESSION['usuario_id']) {
    http_response_code(403);
    exit('No podés archivar tu propia cuenta.');
}

if ($esPost) {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(400);
        exit('Solicitud inválida.');
    }

    try {
        $sql = 'UPDATE usuarios
                SET archivado_en = CURRENT_TIMESTAMP
                WHERE id = :id
                AND archivado_en IS NULL';
        $stmt = $conexion->prepare($sql);
        $stmt->execute(['id' => $id]);

        if ($stmt->rowCount() === 1) {
            $_SESSION['flash'] = ['tipo' => 'ok', 'texto' => 'Usuario archivado correctamente.'];
        } else {
            $_SESSION['flash'] = ['tipo' => 'error', 'texto' => 'El usuario no existe o ya estaba archivado.'];
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $_SESSION['flash'] = ['tipo' => 'error', 'texto' => 'No se pudo archivar el usuario.'];
    }

    header('Location: admin_usuarios.php');
    exit;
}

// GET: pantalla de confirmación previa
try {
    $stmt = $conexion->prepare(
        'SELECT id, nombre, apellido, email
         FROM usuarios WHERE id = :id AND archivado_en IS NULL LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $usuario = $stmt->fetch();
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudo consultar el usuario.');
}

if ($usuario === false) {
    http_response_code(404);
    exit('Usuario no encontrado o ya archivado.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archivar usuario</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
<main class="tarjeta">
    <h1>Archivar usuario</h1>
    <p class="aviso">
        ¿Seguro que querés archivar a
        <strong><?= escapar($usuario['nombre'] . ' ' . $usuario['apellido']) ?></strong>
        (<?= escapar($usuario['email']) ?>)?
        No podrá iniciar sesión, pero sus datos se conservan y se puede reactivar.
    </p>

    <form action="archivar_usuario.php" method="POST">
        <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
        <input type="hidden" name="id" value="<?= (int)$usuario['id'] ?>">
        <button type="submit" class="peligro">Sí, archivar</button>
    </form>

    <p class="enlace"><a href="admin_usuarios.php">Cancelar</a></p>
</main>
</body>
</html>
