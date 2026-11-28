<?php

session_start();
require_once __DIR__ . '/conexion.php';


if (isset($_SESSION['usuario_id'])) {
    header('Location: ' . (($_SESSION['usuario_rol'] ?? '') === 'admin' ? 'admin_usuarios.php' : 'panel.php'));
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $sql = 'SELECT id, nombre, email, password_hash, rol FROM usuarios
                WHERE email = :email
                AND archivado_en IS NULL
                LIMIT 1';
        $stmt = $conexion->prepare($sql);
        $stmt->execute(['email' => $email]);
        $usuario = $stmt->fetch();

        if ($usuario !== false && password_verify($password, $usuario['password_hash'])) {
            session_regenerate_id(true);

            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            $_SESSION['usuario_rol'] = $usuario['rol'];

            if ($usuario['rol'] === 'admin') {
                header('Location: admin_usuarios.php');
            } else {
                header('Location: panel.php');
            }
            exit;
        }

        $error = 'Correo o contraseña incorrectos.';
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'Ocurrió un error. Intentá de nuevo más tarde.';
    }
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
    <title>Iniciar sesión</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
<main class="tarjeta">
    <h1>Iniciar sesión</h1>

    <?php if ($error !== ''): ?>
        <p class="errores"><?= e($error) ?></p>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <label for="email">Correo electrónico</label>
        <input type="email" id="email" name="email" maxlength="254" value="<?= e($email) ?>" required>

        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" required>

        <button type="submit">Ingresar</button>
    </form>

    <p class="enlace">¿No tenés cuenta? <a href="registro.php">Registrate</a></p>
</main>
</body>
</html>
