<?php
// POST /api/inscribir.php (multipart/form-data)
// Registra la inscripción de un alumno a un club junto con su papelería.
require __DIR__ . '/_bootstrap.php';
exigir_metodo('POST');
verificar_tamano_post();

// Campo trampa para bots: un humano nunca lo llena
if (texto($_POST['sitio_web'] ?? '', 50) !== '') {
    json_out(['ok' => true, 'folio' => 'CLB-00000000']);
}

$slug      = texto($_POST['club'] ?? '', 40);
$matricula = strtoupper(texto($_POST['matricula'] ?? '', 20));
$nombre    = texto($_POST['nombre'] ?? '', 150);
$grupo     = texto($_POST['grupo'] ?? '', 40);
$correo    = texto($_POST['correo'] ?? '', 150);
$telefono  = texto($_POST['telefono_tutor'] ?? '', 20);
$acepta    = ($_POST['acepta_privacidad'] ?? '') === '1';

if ($nombre === '' || mb_strlen($nombre) < 5) {
    throw new ApiError('Escribe tu nombre completo.');
}
if (!preg_match('/^[A-Z0-9]{6,20}$/', $matricula)) {
    throw new ApiError('La matrícula debe tener entre 6 y 20 letras o números, sin espacios.');
}
if ($grupo === '') {
    throw new ApiError('Indica tu especialidad, semestre y grupo.');
}
if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    throw new ApiError('El correo no tiene un formato válido.');
}
if ($telefono !== '' && !preg_match('/^[0-9 +()\-]{7,20}$/', $telefono)) {
    throw new ApiError('El teléfono del tutor solo puede contener números.');
}
if (!$acepta) {
    throw new ApiError('Debes aceptar el aviso de privacidad para continuar.');
}

$pdo = db();
$st = $pdo->prepare('SELECT id_club, nombre FROM clubes WHERE slug = ? AND activo = 1');
$st->execute([$slug]);
$club = $st->fetch();
if (!$club) {
    throw new ApiError('El club seleccionado no existe o no está disponible.', 404);
}
$idClub = (int)$club['id_club'];

$st = $pdo->prepare('SELECT id_inscripcion FROM inscripciones WHERE id_club = ? AND matricula = ?');
$st->execute([$idClub, $matricula]);
if ($st->fetch()) {
    throw new ApiError('Esa matrícula ya está inscrita en este club. Consulta tu estatus con tu folio.', 409);
}

$st = $pdo->prepare('SELECT id_requisito, clave, nombre, obligatorio FROM club_requisitos WHERE id_club = ? ORDER BY orden, id_requisito');
$st->execute([$idClub]);
$requisitos = $st->fetchAll();

// 1) Validar TODOS los archivos antes de guardar nada
$validados = [];
foreach ($requisitos as $r) {
    $campo = 'doc_' . $r['clave'];
    $f = $_FILES[$campo] ?? null;
    $sinArchivo = !$f || ($f['error'] === UPLOAD_ERR_NO_FILE);
    if ($sinArchivo) {
        if ($r['obligatorio']) {
            throw new ApiError("Falta el documento obligatorio: «{$r['nombre']}».");
        }
        continue;
    }
    $validados[(int)$r['id_requisito']] = validar_archivo($f, $r['nombre']);
}

// 2) Guardar archivos + registrar en BD (si algo falla, se deshace todo)
$guardados = [];
$folio = '';
try {
    $pdo->beginTransaction();

    $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // sin 0/O/1/I para evitar confusiones
    for ($intento = 0; $intento < 5; $intento++) {
        $folio = 'CLB-';
        for ($i = 0; $i < 8; $i++) {
            $folio .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        }
        $q = $pdo->prepare('SELECT 1 FROM inscripciones WHERE folio = ?');
        $q->execute([$folio]);
        if (!$q->fetch()) {
            break;
        }
    }

    $ahora = ahora();
    $pdo->prepare(
        'INSERT INTO inscripciones (folio, id_club, matricula, nombre_alumno, grupo, correo, telefono_tutor, estatus, fecha_creacion, fecha_actualizacion)
         VALUES (?,?,?,?,?,?,?,?,?,?)'
    )->execute([$folio, $idClub, $matricula, $nombre, $grupo, $correo ?: null, $telefono ?: null, 'pendiente', $ahora, $ahora]);
    $idIns = (int)$pdo->lastInsertId();

    $ins = $pdo->prepare(
        'INSERT INTO documentos (id_inscripcion, id_requisito, nombre_original, archivo, mime, tamano, estatus, fecha_subida)
         VALUES (?,?,?,?,?,?,?,?)'
    );
    foreach ($validados as $idReq => $v) {
        $nombreGuardado = guardar_archivo($v);
        $guardados[] = $nombreGuardado;
        $ins->execute([$idIns, $idReq, $v['nombre'], $nombreGuardado, $v['mime'], $v['size'], 'pendiente', $ahora]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($guardados as $g) {
        borrar_archivo($g);
    }
    if ($e instanceof PDOException && $e->getCode() === '23000') {
        throw new ApiError('Esa matrícula ya está inscrita en este club.', 409);
    }
    throw $e;
}

json_out([
    'ok'      => true,
    'folio'   => $folio,
    'club'    => $club['nombre'],
    'mensaje' => 'Inscripción recibida. Guarda tu folio para consultar el estatus de tu papelería.',
], 201);
