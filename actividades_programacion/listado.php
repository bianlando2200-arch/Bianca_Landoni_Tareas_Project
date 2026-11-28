<?php
require_once __DIR__ . '/conexion.php';

try {
    // Paso 1 y 2: pedirle a MySQL los registros y recuperarlos en PHP
    $sql = 'SELECT id, nombre, apellido, dni, email, fecha_registro
            FROM estudiantes
            ORDER BY id DESC';

    $consulta = $conexion->query($sql);
    $estudiantes = $consulta->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudieron consultar los estudiantes.');
}

// Escapa los valores antes de mostrarlos (evita XSS)
function escaparListado(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listado de estudiantes</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f2f4f8; margin: 0; padding: 24px; }
        main { max-width: 900px; margin: 0 auto; background: #fff; padding: 24px;
               border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,.1); }
        h1 { font-size: 1.4rem; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { padding: 8px 10px; border-bottom: 1px solid #dde1e8; text-align: left; }
        th { background: #1f4fd8; color: #fff; }
        tbody tr:nth-child(even) { background: #f7f8fb; }
        footer { margin-top: 20px; font-size: .85rem; color: #555; }
    </style>
</head>
<body>
<main>
    <h1>Listado de estudiantes</h1>
    <p><strong>Total:</strong> <?= count($estudiantes) ?></p>

    <?php if (empty($estudiantes)): ?>
        <p>No hay estudiantes registrados.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Apellido</th>
                    <th>DNI</th>
                    <th>Email</th>
                    <th>Fecha</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($estudiantes as $estudiante): ?>
                    <tr>
                        <td><?= escaparListado((string)$estudiante['id']) ?></td>
                        <td><?= escaparListado($estudiante['nombre']) ?></td>
                        <td><?= escaparListado($estudiante['apellido']) ?></td>
                        <td><?= escaparListado($estudiante['dni']) ?></td>
                        <td><?= escaparListado($estudiante['email']) ?></td>
                        <td><?= escaparListado($estudiante['fecha_registro']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <footer>Profesor Alan Acosta | <a href="https://alanacosta.site">alanacosta.site</a></footer>
</main>
</body>
</html>
