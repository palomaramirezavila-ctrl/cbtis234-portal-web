-- Deja en el portal exactamente los 11 clubes del CBTis 234.
-- Ejecutar en phpMyAdmin → cbtis234_db → Importar. Se puede correr varias veces.
-- No borra inscripciones: los clubes que ya no aplican (p. ej. Robótica) solo se desactivan.
USE cbtis234_db;

UPDATE clubes SET activo = 0 WHERE slug NOT IN ('arte','fotografia','volleyball','basquet','tocho','carrera','musica','maquillaje','danza','programacion','huellitas');

-- Crea los que falten y renombra/reactiva los que ya existían (p. ej. basquet, musica)
INSERT INTO clubes (slug, nombre, activo) VALUES
    ('arte', 'Arte', 1),
    ('fotografia', 'Fotografía', 1),
    ('volleyball', 'Volleyball', 1),
    ('basquet', 'Basquetbol', 1),
    ('tocho', 'Tocho', 1),
    ('carrera', 'Carrera', 1),
    ('musica', 'Música', 1),
    ('maquillaje', 'Maquillaje Artístico', 1),
    ('danza', 'Danza Contemporánea', 1),
    ('programacion', 'Programación', 1),
    ('huellitas', 'Huellitas de Luz', 1)
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), activo = 1;

INSERT IGNORE INTO club_requisitos (id_club, clave, nombre, descripcion, obligatorio, orden)
SELECT c.id_club, r.clave, r.nombre, r.descripcion, r.obligatorio, r.orden
FROM clubes c
JOIN (
    SELECT 'curp' AS clave, 'CURP' AS nombre, 'Copia legible de tu CURP' AS descripcion, 1 AS obligatorio, 1 AS orden
    UNION ALL SELECT 'constancia', 'Constancia de estudios o credencial vigente', 'Documento que compruebe que eres alumno activo', 1, 2
    UNION ALL SELECT 'carta_tutor', 'Carta de consentimiento del padre o tutor', 'Firmada por tu padre, madre o tutor', 1, 3
) r
WHERE c.slug IN ('arte','fotografia','volleyball','basquet','tocho','carrera','musica','maquillaje','danza','programacion','huellitas');

-- El certificado médico de Basquetbol ya no se pide: se borra si nadie lo ha subido, y si no, queda como opcional
DELETE FROM club_requisitos WHERE clave = 'certificado_medico'
   AND id_requisito NOT IN (SELECT id_requisito FROM documentos);
UPDATE club_requisitos SET obligatorio = 0 WHERE clave = 'certificado_medico';
