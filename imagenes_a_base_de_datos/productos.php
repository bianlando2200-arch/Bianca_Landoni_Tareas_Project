<?php
require_once __DIR__ . '/conexion.php';

try {
    // No se trae el contenido del BLOB, sólo se avisa si existe
    $sql = 'SELECT id, nombre, descripcion, imagen,
                   (imagen_blob IS NOT NULL) AS tiene_blob
            FROM productos
            ORDER BY id DESC';
    $productos = $conexion->query($sql)->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudieron consultar los productos.');
}

function escapar(?string $v): string
{
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
<main>
    <h1>Productos</h1>

    <form action="guardar_producto.php" method="POST" enctype="multipart/form-data">
        <label for="nombre">Nombre</label>
        <input type="text" id="nombre" name="nombre" maxlength="120" required>

        <label for="descripcion">Descripción</label>
        <textarea id="descripcion" name="descripcion" rows="3"></textarea>

        <label for="imagen">Imagen (JPG, PNG o WEBP, máximo 2 MB)</label>
        <input type="file" id="imagen" name="imagen"
               accept="image/jpeg,image/png,image/webp" required>

        <button type="submit">Guardar producto</button>
    </form>

    <h2>Listado (<?= count($productos) ?>)</h2>

    <?php if (empty($productos)): ?>
        <p>Todavía no hay productos cargados.</p>
    <?php else: ?>
        <div class="grilla">
            <?php foreach ($productos as $producto): ?>
                <article class="tarjeta">
                    <?php if (!empty($producto['imagen'])): ?>
                        <!-- Alternativa A: ruta guardada en MySQL -->
                        <img src="<?= escapar($producto['imagen']) ?>" alt="<?= escapar($producto['nombre']) ?>">
                    <?php elseif ($producto['tiene_blob']): ?>
                        <!-- Alternativa B: imagen servida desde la base por ver_imagen.php -->
                        <img src="ver_imagen.php?id=<?= (int)$producto['id'] ?>" alt="<?= escapar($producto['nombre']) ?>">
                    <?php else: ?>
                        <div class="sin-imagen">Sin imagen</div>
                    <?php endif; ?>
                    <h3><?= escapar($producto['nombre']) ?></h3>
                    <p><?= escapar($producto['descripcion']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
