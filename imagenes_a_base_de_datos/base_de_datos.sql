-- Ejecutar en phpMyAdmin > pestaña SQL

CREATE DATABASE IF NOT EXISTS galeria_productos
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE galeria_productos;

-- Alternativa A: se guarda sólo la ruta relativa (ej: uploads/productos/abc123.webp)
CREATE TABLE IF NOT EXISTS productos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    descripcion TEXT,
    imagen VARCHAR(255) DEFAULT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Alternativa B (BLOB): contenido binario guardado directamente en la base.
-- ver_imagen.php lee estas dos columnas para mostrar la imagen.
ALTER TABLE productos
    ADD COLUMN imagen_blob LONGBLOB DEFAULT NULL,
    ADD COLUMN imagen_tipo VARCHAR(50) DEFAULT NULL;
