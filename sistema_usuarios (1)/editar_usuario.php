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

$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';

// Paso 4: recibir el ID y validar que sea un entero
$id = filter_input($esPost ? INPUT_POST : INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    http_response_code(400);
    exit('Identificador inválido.');
}

// Recuperar únicamente usuarios activos
try {
    $stmt = $conexion->prepare(
        'SELECT id, nombre, apellido, dni, email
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
    exit('Usuario no encontrado o archivado.');
}

$errores = [];
$nombre = $usuario['nombre'];
$apellido = $usuario['apellido'];
$dni = $usuario['dni'];
$email = $usuario['email'];

// Paso 5: actualizar con UPDATE parametrizado
if ($esPost) {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(400);
        exit('Solicitud inválida.');
    }

    // Sólo se leen estos cuatro campos: el rol y la contraseña no se pueden cambiar desde acá
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $dni = trim($_POST['dni'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($nombre === '' || mb_strlen($nombre) > 80) {
        $errores[] = 'El nombre es obligatorio (máximo 80 caracteres).';
    }
    if ($apellido === '' || mb_strlen($apellido) > 80) {
        $errores[] = 'El apellido es obligatorio (máximo 80 caracteres).';
    }
    if (!preg_match('/^[0-9]{7,8}$/', $dni)) {
        $errores[] = 'El DNI debe tener 7 u 8 números.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
        $errores[] = 'El correo no es válido.';
    }

    if (empty($errores)) {
        try {
            $sql = 'UPDATE usuarios
                    SET nombre = :nombre,
                        apellido = :apellido,
                        dni = :dni,
                        email = :email
                    WHERE id = :id
                    AND archivado_en IS NULL';
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                'nombre'   => $nombre,
                'apellido' => $apellido,
                'dni'      => $dni,
                'email'    => $email,
                'id'       => $id,
            ]);

            // Si se editó el propio usuario, se actualiza el nombre de la sesión
            if ($id === (int)$_SESSION['usuario_id']) {
                $_SESSION['usuario_nombre'] = $nombre;
            }

            $_SESSION['flash'] = ['tipo' => 'ok', 'texto' => 'Usuario actualizado correctamente.'];
            header('Location: admin_usuarios.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                // UNIQUE: el DNI o el correo ya pertenecen a otro usuario
                $errores[] = 'El DNI o el correo ya están registrados por otro usuario.';
            } else {
                error_log($e->getMessage());
                $errores[] = 'Ocurrió un error al guardar los cambios.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar usuario</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
<main class="tarjeta">
    <h1>Editar usuario</h1>

    <?php if (!empty($errores)): ?>
        <ul class="errores">
            <?php foreach ($errores as $error): ?>
                <li><?= escapar($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form action="editar_usuario.php" method="POST">
        <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
        <input type="hidden" name="id" value="<?= (int)$id ?>">

        <label for="nombre">Nombre</label>
        <input type="text" id="nombre" name="nombre" maxlength="80" value="<?= escapar($nombre) ?>" required>

        <label for="apellido">Apellido</label>
        <input type="text" id="apellido" name="apellido" maxlength="80" value="<?= escapar($apellido) ?>" required>

        <label for="dni">DNI</label>
        <input type="text" id="dni" name="dni" inputmode="numeric" pattern="[0-9]{7,8}" maxlength="8" value="<?= escapar($dni) ?>" required>

        <label for="email">Correo electrónico</label>
        <input type="email" id="email" name="email" maxlength="254" value="<?= escapar($email) ?>" required>

        <button type="submit">Guardar cambios</button>
    </form>

    <p class="enlace"><a href="admin_usuarios.php">Volver al listado</a></p>
</main>
</body>
</html>
