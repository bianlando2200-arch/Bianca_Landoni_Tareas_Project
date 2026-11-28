<?php
require_once __DIR__ . '/conexion.php';

$errores = [];
$mensaje = '';
$nombre = '';
$apellido = '';
$dni = '';
$email = '';

// Recepción y validación en el servidor
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $dni = trim($_POST['dni'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($nombre === '') {
        $errores[] = 'El nombre es obligatorio.';
    }
    if ($apellido === '') {
        $errores[] = 'El apellido es obligatorio.';
    }
    if ($dni === '' || !preg_match('/^[0-9]{7,8}$/', $dni)) {
        $errores[] = 'El DNI debe tener 7 u 8 números.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Ingresá un correo válido.';
    }

    // Inserción con consulta preparada
    if (empty($errores)) {
        try {
            $sql = 'INSERT INTO estudiantes (nombre, apellido, dni, email)
                    VALUES (:nombre, :apellido, :dni, :email)';
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                'nombre'   => $nombre,
                'apellido' => $apellido,
                'dni'      => $dni,
                'email'    => $email,
            ]);

            $mensaje = 'Estudiante registrado correctamente.';

            // Limpiar variables para vaciar el formulario
            $nombre = '';
            $apellido = '';
            $dni = '';
            $email = '';
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ese DNI ya está registrado.';
            } else {
                error_log($e->getMessage());
                $errores[] = 'Ocurrió un error al guardar los datos.';
            }
        }
    }
}

// Escapa la salida para evitar XSS
function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de estudiantes</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f2f4f8; margin: 0; padding: 24px; }
        .tarjeta { max-width: 420px; margin: 0 auto; background: #fff; padding: 24px;
                   border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,.1); }
        h1 { font-size: 1.4rem; margin-top: 0; }
        label { display: block; margin-top: 12px; font-weight: bold; }
        input { width: 100%; padding: 8px; margin-top: 4px; box-sizing: border-box; }
        button { margin-top: 18px; width: 100%; padding: 10px; background: #1f4fd8;
                 color: #fff; border: 0; border-radius: 6px; font-size: 1rem; cursor: pointer; }
        .ok { background: #e3f6e8; color: #17692f; padding: 10px; border-radius: 6px; }
        .errores { background: #fdeaea; color: #9b1c1c; padding: 10px 10px 10px 28px; border-radius: 6px; }
    </style>
</head>
<body>
<div class="tarjeta">
    <h1>Registro de estudiantes</h1>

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

    <form action="index.php" method="POST">
        <label for="nombre">Nombre:</label>
        <input type="text" id="nombre" name="nombre" maxlength="80"
               value="<?= escapar($nombre) ?>" required>

        <label for="apellido">Apellido:</label>
        <input type="text" id="apellido" name="apellido" maxlength="80"
               value="<?= escapar($apellido) ?>" required>

        <label for="dni">DNI:</label>
        <input type="text" id="dni" name="dni" inputmode="numeric"
               pattern="[0-9]{7,8}" maxlength="8"
               value="<?= escapar($dni) ?>" required>

        <label for="email">Correo electrónico:</label>
        <input type="email" id="email" name="email" maxlength="254"
               value="<?= escapar($email) ?>" required>

        <button type="submit">Registrar estudiante</button>
    </form>
</div>
</body>
</html>