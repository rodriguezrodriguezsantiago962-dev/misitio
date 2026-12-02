-- Esquema inicial. Docker lo ejecuta automáticamente la primera vez que se crea el volumen.
CREATE TABLE IF NOT EXISTS usuarios (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    nombre   VARCHAR(150) NOT NULL,
    email    VARCHAR(150) NOT NULL,
    telefono VARCHAR(30)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
