<?php
session_start();

// Autenticación (¿quién inició sesión?) y autorización (¿qué puede hacer?)
if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_rol'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Acceso denegado.');
}

// A partir de aquí sólo llegan administradores
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/escapar.php';

// Token CSRF para los formularios POST
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// Mensaje de otra página (editar, archivar, reactivar)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$errores = [];
$mensaje = '';
$nombre = $apellido = $dni = $email = '';
$rol = 'usuario';

// ---------- Alta de usuarios por el administrador ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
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

// ---------- Paso 1 y 2: buscar usuarios con PDO ----------
$buscar = $_GET['buscar'] ?? '';
$buscar = is_string($buscar) ? mb_substr(trim($buscar), 0, 100) : '';

$sql = 'SELECT id, nombre, apellido, dni, email, rol, creado_en, archivado_en
        FROM usuarios
        WHERE archivado_en IS NULL';
$parametros = [];

if ($buscar !== '') {
    $sql .= ' AND (nombre LIKE :nombre OR apellido LIKE :apellido OR dni LIKE :dni OR email LIKE :email)';
    // Se escapan % y _ para que se busquen como texto literal
    $termino = '%' . addcslashes($buscar, '%_\\') . '%';
    $parametros = [
        'nombre'   => $termino,
        'apellido' => $termino,
        'dni'      => $termino,
        'email'    => $termino,
    ];
}
$sql .= ' ORDER BY id DESC';

try {
    $stmt = $conexion->prepare($sql);
    $stmt->execute($parametros);
    $usuarios = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudieron consultar los usuarios.');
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
    <p>Sesión iniciada como <strong><?= escapar($_SESSION['usuario_nombre'] ?? '') ?></strong> (admin).
       <a href="usuarios_archivados.php">Ver archivados</a> ·
       <a href="cerrar_sesion.php">Cerrar sesión</a></p>

    <?php if ($flash !== null): ?>
        <p class="<?= ($flash['tipo'] ?? '') === 'ok' ? 'ok' : 'errores' ?>"><?= escapar($flash['texto'] ?? '') ?></p>
    <?php endif; ?>

    <h2>Usuarios activos (<?= count($usuarios) ?>)</h2>

    <form method="GET" action="admin_usuarios.php" class="busqueda">
        <input type="search" name="buscar" maxlength="100"
               placeholder="Nombre, apellido, DNI o correo"
               value="<?= escapar($buscar) ?>">
        <button type="submit">Buscar</button>
        <?php if ($buscar !== ''): ?>
            <a href="admin_usuarios.php">Limpiar</a>
        <?php endif; ?>
    </form>

    <?php if (empty($usuarios)): ?>
        <p>No se encontraron usuarios.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Nombre</th><th>Apellido</th><th>DNI</th>
                    <th>Correo</th><th>Rol</th><th>Estado</th><th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td><?= escapar((string)$u['id']) ?></td>
                        <td><?= escapar($u['nombre']) ?></td>
                        <td><?= escapar($u['apellido']) ?></td>
                        <td><?= escapar($u['dni']) ?></td>
                        <td><?= escapar($u['email']) ?></td>
                        <td><?= escapar($u['rol']) ?></td>
                        <td><span class="activo">● Activo</span></td>
                        <td class="acciones">
                            <a href="editar_usuario.php?id=<?= (int)$u['id'] ?>">Editar</a>
                            <?php if ((int)$u['id'] !== (int)$_SESSION['usuario_id']): ?>
                                <a href="archivar_usuario.php?id=<?= (int)$u['id'] ?>">Archivar</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h2>Crear usuario</h2>

    <?php if ($mensaje !== ''): ?>
        <p class="ok"><?= escapar($mensaje) ?></p>
    <?php endif; ?>

    <?php if (!empty($errores)): ?>
        <ul class="errores">
            <?php foreach ($errores as $error): ?>
                <li><?= escapar($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form action="admin_usuarios.php" method="POST">
        <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">

        <label for="nombre">Nombre</label>
        <input type="text" id="nombre" name="nombre" maxlength="80" value="<?= escapar($nombre) ?>" required>

        <label for="apellido">Apellido</label>
        <input type="text" id="apellido" name="apellido" maxlength="80" value="<?= escapar($apellido) ?>" required>

        <label for="dni">DNI</label>
        <input type="text" id="dni" name="dni" inputmode="numeric" pattern="[0-9]{7,8}" maxlength="8" value="<?= escapar($dni) ?>" required>

        <label for="email">Correo electrónico</label>
        <input type="email" id="email" name="email" maxlength="254" value="<?= escapar($email) ?>" required>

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
</main>
</body>
</html>
