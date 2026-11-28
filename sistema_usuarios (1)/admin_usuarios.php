<?php
session_start();


if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_rol'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Acceso denegado.');
}


require_once __DIR__ . '/conexion.php';


if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$errores = [];
$mensaje = '';
$nombre = $apellido = $dni = $email = '';
$rol = 'usuario';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Solicitud inválida.');
    }

    $nombre = trim($_POST['nombre'] ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $dni = trim($_POST['dni'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';
    $rol = $_POST['rol'] ?? 'usuario';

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
    if (strlen($password) < 8) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    }
    if ($password !== $confirmar) {
        $errores[] = 'Las contraseñas no coinciden.';
    }
    // El rol se valida contra una lista cerrada
    if (!in_array($rol, ['usuario', 'admin'], true)) {
        $errores[] = 'El rol no es válido.';
    }

    if (empty($errores)) {
        try {
            $sql = 'INSERT INTO usuarios (nombre, apellido, dni, email, password_hash, rol)
                    VALUES (:nombre, :apellido, :dni, :email, :password_hash, :rol)';
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                'nombre'        => $nombre,
                'apellido'      => $apellido,
                'dni'           => $dni,
                'email'         => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'rol'           => $rol,
            ]);
            $mensaje = 'Usuario creado correctamente.';
            $nombre = $apellido = $dni = $email = '';
            $rol = 'usuario';
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'El DNI o el correo ya están registrados.';
            } else {
                error_log($e->getMessage());
                $errores[] = 'Ocurrió un error al crear el usuario.';
            }
        }
    }
}


try {
    $usuarios = $conexion->query(
        'SELECT id, nombre, apellido, dni, email, rol, creado_en
         FROM usuarios
         WHERE archivado_en IS NULL
         ORDER BY id DESC'
    )->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudieron consultar los usuarios.');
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
    <title>Administración de usuarios</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
<main class="tarjeta ancha">
    <h1>Administración de usuarios</h1>
    <p>Sesión iniciada como <strong><?= e($_SESSION['usuario_nombre'] ?? '') ?></strong> (admin).
       <a href="cerrar_sesion.php">Cerrar sesión</a></p>

    <h2>Crear usuario</h2>

    <?php if ($mensaje !== ''): ?>
        <p class="ok"><?= e($mensaje) ?></p>
    <?php endif; ?>

    <?php if (!empty($errores)): ?>
        <ul class="errores">
            <?php foreach ($errores as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form action="admin_usuarios.php" method="POST">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

        <label for="nombre">Nombre</label>
        <input type="text" id="nombre" name="nombre" maxlength="80" value="<?= e($nombre) ?>" required>

        <label for="apellido">Apellido</label>
        <input type="text" id="apellido" name="apellido" maxlength="80" value="<?= e($apellido) ?>" required>

        <label for="dni">DNI</label>
        <input type="text" id="dni" name="dni" inputmode="numeric" pattern="[0-9]{7,8}" maxlength="8" value="<?= e($dni) ?>" required>

        <label for="email">Correo electrónico</label>
        <input type="email" id="email" name="email" maxlength="254" value="<?= e($email) ?>" required>

        <label for="rol">Rol</label>
        <select id="rol" name="rol">
            <option value="usuario" <?= $rol === 'usuario' ? 'selected' : '' ?>>usuario</option>
            <option value="admin" <?= $rol === 'admin' ? 'selected' : '' ?>>admin</option>
        </select>

        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" minlength="8" required>

        <label for="confirmar">Confirmar contraseña</label>
        <input type="password" id="confirmar" name="confirmar" minlength="8" required>

        <button type="submit">Crear usuario</button>
    </form>

    <h2>Usuarios registrados (<?= count($usuarios) ?>)</h2>

    <?php if (empty($usuarios)): ?>
        <p>No hay usuarios registrados.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Nombre</th><th>Apellido</th><th>DNI</th>
                    <th>Correo</th><th>Rol</th><th>Alta</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td><?= e((string)$u['id']) ?></td>
                        <td><?= e($u['nombre']) ?></td>
                        <td><?= e($u['apellido']) ?></td>
                        <td><?= e($u['dni']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><?= e($u['rol']) ?></td>
                        <td><?= e($u['creado_en']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>
</body>
</html>
