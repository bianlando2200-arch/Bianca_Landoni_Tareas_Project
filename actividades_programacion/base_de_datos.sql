
CREATE DATABASE IF NOT EXISTS instituto_sagrado_corazon
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE instituto_sagrado_corazon;

CREATE TABLE IF NOT EXISTS estudiantes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    apellido VARCHAR(80) NOT NULL,
    dni VARCHAR(20) NOT NULL UNIQUE,
    email VARCHAR(254) NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

SELECT id, nombre, apellido, dni, email, fecha_registro
FROM estudiantes
ORDER BY id DESC;
