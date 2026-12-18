CREATE TABLE IF NOT EXISTS ajustes (clave VARCHAR(60) NOT NULL PRIMARY KEY, valor TEXT){fin};
CREATE TABLE IF NOT EXISTS refugios (
  id {id}, slug VARCHAR(90) NOT NULL UNIQUE, nombre VARCHAR(140) NOT NULL, tipo VARCHAR(20) NOT NULL DEFAULT 'protectora',
  direccion VARCHAR(220), municipio VARCHAR(90), cp VARCHAR(10), lat DECIMAL(9,6), lng DECIMAL(9,6), exacta SMALLINT NOT NULL DEFAULT 1,
  tel VARCHAR(40), tel2 VARCHAR(40), whatsapp VARCHAR(40), email VARCHAR(160), web VARCHAR(200), facebook VARCHAR(200), instagram VARCHAR(200),
  horario TEXT, descripcion TEXT, aviso TEXT, notas TEXT, confirmado SMALLINT NOT NULL DEFAULT 0, activo SMALLINT NOT NULL DEFAULT 1, creado DATETIME NOT NULL, actualizado DATETIME
){fin};
CREATE TABLE IF NOT EXISTS usuarios (
  id {id}, email VARCHAR(160) NOT NULL UNIQUE, nombre VARCHAR(120), clave VARCHAR(255), rol VARCHAR(12) NOT NULL DEFAULT 'refugio',
  refugio_id INT, activo SMALLINT NOT NULL DEFAULT 1, ficha VARCHAR(64), ficha_caduca DATETIME, ultimo DATETIME, creado DATETIME NOT NULL
){fin};
CREATE TABLE IF NOT EXISTS solicitudes (
  id {id}, entidad VARCHAR(140) NOT NULL, refugio_id INT, persona VARCHAR(120) NOT NULL, email VARCHAR(160) NOT NULL, tel VARCHAR(40),
  municipio VARCHAR(90), mensaje TEXT, estado VARCHAR(12) NOT NULL DEFAULT 'pendiente', creado DATETIME NOT NULL
){fin};
CREATE TABLE IF NOT EXISTS avisos (
  id {id}, codigo VARCHAR(12) NOT NULL UNIQUE, ficha VARCHAR(64) NOT NULL, tipo VARCHAR(12) NOT NULL, estado VARCHAR(12) NOT NULL DEFAULT 'activo',
  especie VARCHAR(12) NOT NULL, nombre VARCHAR(60), raza VARCHAR(80), sexo VARCHAR(10), tamano VARCHAR(10), colores VARCHAR(160), collar VARCHAR(160),
  chip VARCHAR(4), herido SMALLINT NOT NULL DEFAULT 0, recompensa SMALLINT NOT NULL DEFAULT 0, descripcion TEXT,
  fecha DATETIME NOT NULL, direccion VARCHAR(240), municipio VARCHAR(90), lat DECIMAL(9,6) NOT NULL, lng DECIMAL(9,6) NOT NULL,
  contacto VARCHAR(90), email VARCHAR(160), tel VARCHAR(40), ver_tel SMALLINT NOT NULL DEFAULT 0, refugio_id INT,
  visitas INT NOT NULL DEFAULT 0, ip VARCHAR(64), creado DATETIME NOT NULL, actualizado DATETIME NOT NULL, renovado DATETIME NOT NULL, recordado DATETIME, cerrado DATETIME
){fin};
CREATE INDEX avisos_lista ON avisos (estado, tipo, renovado);
CREATE INDEX avisos_zona ON avisos (estado, lat, lng);
CREATE TABLE IF NOT EXISTS avistamientos (
  id {id}, aviso_id INT NOT NULL, fecha DATETIME NOT NULL, direccion VARCHAR(240), municipio VARCHAR(90), lat DECIMAL(9,6) NOT NULL, lng DECIMAL(9,6) NOT NULL,
  comentario TEXT, nombre VARCHAR(90), contacto VARCHAR(160), estado VARCHAR(12) NOT NULL DEFAULT 'visible', ip VARCHAR(64), creado DATETIME NOT NULL
){fin};
CREATE INDEX avistamientos_aviso ON avistamientos (aviso_id, fecha);
CREATE TABLE IF NOT EXISTS adopciones (
  id {id}, codigo VARCHAR(12) NOT NULL UNIQUE, refugio_id INT NOT NULL, estado VARCHAR(12) NOT NULL DEFAULT 'disponible', nombre VARCHAR(60) NOT NULL,
  especie VARCHAR(12) NOT NULL, raza VARCHAR(80), sexo VARCHAR(10), edad VARCHAR(12), edad_texto VARCHAR(40), tamano VARCHAR(10), colores VARCHAR(160),
  con_perros VARCHAR(4), con_gatos VARCHAR(4), con_ninos VARCHAR(4), esterilizado SMALLINT NOT NULL DEFAULT 0, vacunado SMALLINT NOT NULL DEFAULT 0, chip SMALLINT NOT NULL DEFAULT 0,
  urgente SMALLINT NOT NULL DEFAULT 0, acogida SMALLINT NOT NULL DEFAULT 0, descripcion TEXT, visitas INT NOT NULL DEFAULT 0, creado DATETIME NOT NULL, actualizado DATETIME NOT NULL
){fin};
CREATE INDEX adopciones_lista ON adopciones (estado, especie, actualizado);
CREATE TABLE IF NOT EXISTS fotos (
  id {id}, de VARCHAR(14) NOT NULL, de_id INT NOT NULL, archivo VARCHAR(60) NOT NULL, ancho INT NOT NULL, alto INT NOT NULL, orden INT NOT NULL DEFAULT 0
){fin};
CREATE INDEX fotos_de ON fotos (de, de_id, orden);
CREATE TABLE IF NOT EXISTS mensajes (
  id {id}, de VARCHAR(14) NOT NULL, de_id INT NOT NULL, refugio_id INT, nombre VARCHAR(90) NOT NULL, email VARCHAR(160), tel VARCHAR(40),
  texto TEXT NOT NULL, leido SMALLINT NOT NULL DEFAULT 0, ip VARCHAR(64), creado DATETIME NOT NULL
){fin};
CREATE INDEX mensajes_de ON mensajes (de, de_id);
CREATE TABLE IF NOT EXISTS alertas (
  id {id}, email VARCHAR(160) NOT NULL, especie VARCHAR(12), direccion VARCHAR(240), lat DECIMAL(9,6) NOT NULL, lng DECIMAL(9,6) NOT NULL,
  radio INT NOT NULL DEFAULT 10, ficha VARCHAR(64) NOT NULL, confirmada SMALLINT NOT NULL DEFAULT 0, creado DATETIME NOT NULL
){fin};
CREATE TABLE IF NOT EXISTS denuncias (
  id {id}, de VARCHAR(14) NOT NULL, de_id INT NOT NULL, motivo VARCHAR(40) NOT NULL, texto TEXT, resuelta SMALLINT NOT NULL DEFAULT 0, ip VARCHAR(64), creado DATETIME NOT NULL
){fin};
CREATE TABLE IF NOT EXISTS correos (
  id {id}, para VARCHAR(160) NOT NULL, asunto VARCHAR(200) NOT NULL, html TEXT NOT NULL, responder VARCHAR(160), intentos SMALLINT NOT NULL DEFAULT 0, estado VARCHAR(10) NOT NULL DEFAULT 'cola', creado DATETIME NOT NULL
){fin};
CREATE INDEX correos_estado ON correos (estado, creado);
CREATE TABLE IF NOT EXISTS cache (clave VARCHAR(80) NOT NULL PRIMARY KEY, valor TEXT NOT NULL, caduca DATETIME NOT NULL){fin};
CREATE TABLE IF NOT EXISTS limites (clave VARCHAR(90) NOT NULL PRIMARY KEY, cuenta INT NOT NULL, caduca DATETIME NOT NULL){fin}
;
CREATE TABLE IF NOT EXISTS visitas (
  dia DATE NOT NULL, huella VARCHAR(32) NOT NULL, paginas INT NOT NULL DEFAULT 1, movil SMALLINT NOT NULL DEFAULT 0, app SMALLINT NOT NULL DEFAULT 0, PRIMARY KEY (dia, huella)
){fin};
CREATE TABLE IF NOT EXISTS resumen_dia (dia DATE NOT NULL PRIMARY KEY, visitantes INT NOT NULL, paginas INT NOT NULL, movil INT NOT NULL, app INT NOT NULL){fin};
CREATE TABLE IF NOT EXISTS resumen_mes (mes VARCHAR(7) NOT NULL PRIMARY KEY, visitantes INT NOT NULL){fin};
CREATE TABLE IF NOT EXISTS conteos (dia DATE NOT NULL, clase VARCHAR(10) NOT NULL, nombre VARCHAR(80) NOT NULL, n INT NOT NULL, PRIMARY KEY (dia, clase, nombre)){fin};
CREATE TABLE IF NOT EXISTS personas (huella VARCHAR(40) NOT NULL PRIMARY KEY, tipo VARCHAR(12) NOT NULL, veces INT NOT NULL DEFAULT 1, creado DATETIME NOT NULL, ultimo DATETIME NOT NULL){fin};
CREATE INDEX personas_creado ON personas (creado);
ALTER TABLE correos ADD COLUMN enviado DATETIME;
ALTER TABLE correos ADD COLUMN prioridad SMALLINT NOT NULL DEFAULT 1
