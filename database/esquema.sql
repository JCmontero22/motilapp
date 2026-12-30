-- Base de datos de Motilapp. La crea install.php; también se puede importar en phpMyAdmin.
-- Las horas se guardan como minutos desde medianoche (9:30 a. m. = 570), en la zona horaria de la barbería.
-- Todas las tablas terminan en _motilapp para poder compartir la base con otros sistemas.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS barberias_motilapp (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL,
  slug VARCHAR(45) NOT NULL UNIQUE,
  ciudad VARCHAR(60) NOT NULL,
  direccion VARCHAR(120) NOT NULL DEFAULT '',
  telefono VARCHAR(25) NOT NULL DEFAULT '',
  descripcion VARCHAR(240) NOT NULL DEFAULT '',
  color CHAR(7) NOT NULL DEFAULT '#23262d',
  logo VARCHAR(80) NOT NULL DEFAULT '',
  zona_horaria VARCHAR(64) NOT NULL DEFAULT 'America/Bogota',
  pagado_hasta DATE NOT NULL,
  ha_pagado TINYINT(1) NOT NULL DEFAULT 0,
  creada_en DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuarios_motilapp (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  barberia_id INT UNSIGNED NOT NULL,
  correo VARCHAR(120) NOT NULL UNIQUE,
  clave VARCHAR(255) NOT NULL,
  FOREIGN KEY (barberia_id) REFERENCES barberias_motilapp(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recuperaciones_motilapp (
  huella CHAR(64) PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  vence DATETIME NOT NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios_motilapp(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS servicios_motilapp (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  barberia_id INT UNSIGNED NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  descripcion VARCHAR(140) NOT NULL DEFAULT '',
  precio INT UNSIGNED NOT NULL,
  duracion SMALLINT UNSIGNED NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (barberia_id) REFERENCES barberias_motilapp(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS barberos_motilapp (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  barberia_id INT UNSIGNED NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  especialidad VARCHAR(100) NOT NULL DEFAULT '',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  todos_servicios TINYINT(1) NOT NULL DEFAULT 1,
  horario_propio TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (barberia_id) REFERENCES barberias_motilapp(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS barbero_servicio_motilapp (
  barbero_id INT UNSIGNED NOT NULL,
  servicio_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (barbero_id, servicio_id),
  FOREIGN KEY (barbero_id) REFERENCES barberos_motilapp(id) ON DELETE CASCADE,
  FOREIGN KEY (servicio_id) REFERENCES servicios_motilapp(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- barbero_id vacío: horario general de la barbería. dia: 0 = domingo ... 6 = sábado. Sin fila: ese día no abre.
CREATE TABLE IF NOT EXISTS horarios_motilapp (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  barberia_id INT UNSIGNED NOT NULL,
  barbero_id INT UNSIGNED NULL,
  dia TINYINT UNSIGNED NOT NULL,
  abre SMALLINT UNSIGNED NOT NULL,
  cierra SMALLINT UNSIGNED NOT NULL,
  descanso_inicio SMALLINT UNSIGNED NULL,
  descanso_fin SMALLINT UNSIGNED NULL,
  FOREIGN KEY (barberia_id) REFERENCES barberias_motilapp(id) ON DELETE CASCADE,
  FOREIGN KEY (barbero_id) REFERENCES barberos_motilapp(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- barbero_id vacío: ese día cierra toda la barbería.
CREATE TABLE IF NOT EXISTS dias_libres_motilapp (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  barberia_id INT UNSIGNED NOT NULL,
  barbero_id INT UNSIGNED NULL,
  fecha DATE NOT NULL,
  FOREIGN KEY (barberia_id) REFERENCES barberias_motilapp(id) ON DELETE CASCADE,
  FOREIGN KEY (barbero_id) REFERENCES barberos_motilapp(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarda copia del servicio, barbero y precio: si luego cambian o se borran, el historial no se altera.
CREATE TABLE IF NOT EXISTS citas_motilapp (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token CHAR(32) NOT NULL UNIQUE,
  barberia_id INT UNSIGNED NOT NULL,
  barbero_id INT UNSIGNED NOT NULL,
  servicio_id INT UNSIGNED NOT NULL,
  fecha DATE NOT NULL,
  inicio SMALLINT UNSIGNED NOT NULL,
  duracion SMALLINT UNSIGNED NOT NULL,
  precio INT UNSIGNED NOT NULL,
  servicio VARCHAR(60) NOT NULL,
  barbero VARCHAR(60) NOT NULL,
  cliente VARCHAR(60) NOT NULL,
  telefono VARCHAR(25) NOT NULL,
  nota VARCHAR(200) NOT NULL DEFAULT '',
  estado ENUM('pendiente','atendida','no_asistio','cancelada') NOT NULL DEFAULT 'pendiente',
  creada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY por_dia (barberia_id, fecha),
  FOREIGN KEY (barberia_id) REFERENCES barberias_motilapp(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pagos_motilapp (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  barberia_id INT UNSIGNED NOT NULL,
  fecha DATE NOT NULL,
  meses TINYINT UNSIGNED NOT NULL,
  valor INT UNSIGNED NOT NULL,
  nota VARCHAR(120) NOT NULL DEFAULT '',
  hasta DATE NOT NULL,
  antes_hasta DATE NOT NULL,
  antes_pagado TINYINT(1) NOT NULL,
  FOREIGN KEY (barberia_id) REFERENCES barberias_motilapp(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ajustes_motilapp (
  clave VARCHAR(30) PRIMARY KEY,
  valor VARCHAR(300) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO ajustes_motilapp VALUES ('precio', '50000'), ('como_pagar', ''), ('whatsapp', '');

CREATE TABLE IF NOT EXISTS intentos_motilapp (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  accion VARCHAR(20) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  momento INT UNSIGNED NOT NULL,
  KEY por_ip (accion, ip, momento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
