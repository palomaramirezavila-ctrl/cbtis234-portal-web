-- =====================================================================
--  CBTis 234 · Módulo de papelería para clubes y talleres
--  Ejecutar en phpMyAdmin (pestaña SQL) sobre la base cbtis234_db.
--  Es seguro ejecutarlo varias veces (usa IF NOT EXISTS / INSERT IGNORE).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS cbtis234_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cbtis234_db;

-- Cuentas de docentes y administradores (las contraseñas se guardan con hash, nunca en texto)
CREATE TABLE IF NOT EXISTS usuarios_portal (
    id_usuario        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario           VARCHAR(50)  NOT NULL UNIQUE,
    nombre            VARCHAR(120) NOT NULL,
    password_hash     VARCHAR(255) NOT NULL,
    rol               ENUM('admin','docente') NOT NULL DEFAULT 'docente',
    activo            TINYINT(1)   NOT NULL DEFAULT 1,
    intentos_fallidos INT          NOT NULL DEFAULT 0,
    bloqueado_hasta   DATETIME     NULL,
    creado_en         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS clubes (
    id_club  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug     VARCHAR(40)  NOT NULL UNIQUE,      -- coincide con la clave usada en el portal (robotica, musica, basquet)
    nombre   VARCHAR(120) NOT NULL,
    activo   TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Qué docentes atienden cada club (un docente solo ve la papelería de sus clubes)
CREATE TABLE IF NOT EXISTS club_docentes (
    id_club    INT UNSIGNED NOT NULL,
    id_usuario INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_club, id_usuario),
    FOREIGN KEY (id_club)    REFERENCES clubes(id_club)       ON DELETE CASCADE,
    FOREIGN KEY (id_usuario) REFERENCES usuarios_portal(id_usuario)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Documentos que pide cada club
CREATE TABLE IF NOT EXISTS club_requisitos (
    id_requisito INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_club      INT UNSIGNED NOT NULL,
    clave        VARCHAR(40)  NOT NULL,
    nombre       VARCHAR(150) NOT NULL,
    descripcion  VARCHAR(255) NULL,
    obligatorio  TINYINT(1)   NOT NULL DEFAULT 1,
    orden        INT          NOT NULL DEFAULT 0,
    UNIQUE KEY uq_club_clave (id_club, clave),
    FOREIGN KEY (id_club) REFERENCES clubes(id_club) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS inscripciones (
    id_inscripcion      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    folio               VARCHAR(16)  NOT NULL UNIQUE,
    id_club             INT UNSIGNED NOT NULL,
    matricula           VARCHAR(20)  NOT NULL,
    nombre_alumno       VARCHAR(150) NOT NULL,
    grupo               VARCHAR(40)  NOT NULL,
    correo              VARCHAR(150) NULL,
    telefono_tutor      VARCHAR(20)  NULL,
    estatus             ENUM('pendiente','incompleta','aprobada','rechazada') NOT NULL DEFAULT 'pendiente',
    observaciones       TEXT NULL,
    revisado_por        INT UNSIGNED NULL,
    fecha_creacion      DATETIME NOT NULL,
    fecha_actualizacion DATETIME NOT NULL,
    UNIQUE KEY uq_club_matricula (id_club, matricula),
    KEY idx_estatus (estatus),
    FOREIGN KEY (id_club)      REFERENCES clubes(id_club),
    FOREIGN KEY (revisado_por) REFERENCES usuarios_portal(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS documentos (
    id_documento    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_inscripcion  INT UNSIGNED NOT NULL,
    id_requisito    INT UNSIGNED NOT NULL,
    nombre_original VARCHAR(150) NOT NULL,
    archivo         VARCHAR(80)  NOT NULL,       -- nombre aleatorio dentro de storage/papeleria
    mime            VARCHAR(60)  NOT NULL,
    tamano          INT UNSIGNED NOT NULL,
    estatus         ENUM('pendiente','aprobado','rechazado') NOT NULL DEFAULT 'pendiente',
    observacion     VARCHAR(500) NULL,
    fecha_subida    DATETIME NOT NULL,
    revisado_por    INT UNSIGNED NULL,
    fecha_revision  DATETIME NULL,
    UNIQUE KEY uq_ins_req (id_inscripcion, id_requisito),
    FOREIGN KEY (id_inscripcion) REFERENCES inscripciones(id_inscripcion) ON DELETE CASCADE,
    FOREIGN KEY (id_requisito)   REFERENCES club_requisitos(id_requisito),
    FOREIGN KEY (revisado_por)   REFERENCES usuarios_portal(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------- Datos iniciales (clubes del plantel) ----------------------
INSERT IGNORE INTO clubes (slug, nombre) VALUES
    ('arte', 'Arte'),
    ('fotografia', 'Fotografía'),
    ('volleyball', 'Volleyball'),
    ('basquet', 'Basquetbol'),
    ('tocho', 'Tocho'),
    ('carrera', 'Carrera'),
    ('musica', 'Música'),
    ('maquillaje', 'Maquillaje Artístico'),
    ('danza', 'Danza Contemporánea'),
    ('programacion', 'Programación'),
    ('huellitas', 'Huellitas de Luz');

INSERT IGNORE INTO club_requisitos (id_club, clave, nombre, descripcion, obligatorio, orden)
SELECT c.id_club, r.clave, r.nombre, r.descripcion, r.obligatorio, r.orden
FROM clubes c
JOIN (
    SELECT 'curp' AS clave, 'CURP' AS nombre, 'Copia legible de tu CURP' AS descripcion, 1 AS obligatorio, 1 AS orden
    UNION ALL SELECT 'constancia', 'Constancia de estudios o credencial vigente', 'Documento que compruebe que eres alumno activo', 1, 2
    UNION ALL SELECT 'carta_tutor', 'Carta de consentimiento del padre o tutor', 'Firmada por tu padre, madre o tutor', 1, 3
) r
WHERE c.slug IN ('arte','fotografia','volleyball','basquet','tocho','carrera','musica','maquillaje','danza','programacion','huellitas');
