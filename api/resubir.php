<?php
// POST /api/resubir.php (multipart)  folio, matricula, doc_<clave>...
// El alumno corrige documentos rechazados (o sube los que le faltan).
require __DIR__ . '/_bootstrap.php';
exigir_metodo('POST');
verificar_tamano_post();

$folio = strtoupper(texto($_POST['folio'] ?? '', 16));
$matricula = strtoupper(texto($_POST['matricula'] ?? '', 20));

$pdo = db();
$st = $pdo->prepare('SELECT id_inscripcion, id_club, estatus FROM inscripciones WHERE folio = ? AND matricula = ?');
$st->execute([$folio, $matricula]);
$ins = $st->fetch();
if (!$ins) {
    usleep(400000);
    throw new ApiError('No encontramos una inscripción con ese folio y matrícula.', 404);
}
if ($ins['estatus'] === 'rechazada') {
    throw new ApiError('Esta inscripción fue rechazada. Acércate con el docente responsable.', 403);
}
$idIns = (int)$ins['id_inscripcion'];

$docs = detalle_documentos($idIns, (int)$ins['id_club']);
$validados = [];
foreach ($docs as $d) {
    $f = $_FILES['doc_' . $d['clave']] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        continue;
    }
    if (!in_array($d['estatus'], ['faltante', 'rechazado'], true)) {
        throw new ApiError("«{$d['nombre']}» ya fue enviado y no puede reemplazarse.", 409);
    }
    $validados[$d['id_requisito']] = [validar_archivo($f, $d['nombre']), $d['id_documento']];
}
if (!$validados) {
    throw new ApiError('Selecciona al menos un archivo para enviar.');
}

$guardados = [];
$viejos = [];
try {
    $pdo->beginTransaction();
    $ahora = ahora();
    foreach ($validados as $idReq => [$v, $idDocViejo]) {
        $nuevo = guardar_archivo($v);
        $guardados[] = $nuevo;
        if ($idDocViejo) {
            $q = $pdo->prepare('SELECT archivo FROM documentos WHERE id_documento = ?');
            $q->execute([$idDocViejo]);
            $viejos[] = $q->fetchColumn();
            $pdo->prepare(
                "UPDATE documentos SET nombre_original = ?, archivo = ?, mime = ?, tamano = ?, estatus = 'pendiente',
                        observacion = NULL, fecha_subida = ?, revisado_por = NULL, fecha_revision = NULL
                  WHERE id_documento = ?"
            )->execute([$v['nombre'], $nuevo, $v['mime'], $v['size'], $ahora, $idDocViejo]);
        } else {
            $pdo->prepare(
                "INSERT INTO documentos (id_inscripcion, id_requisito, nombre_original, archivo, mime, tamano, estatus, fecha_subida)
                 VALUES (?,?,?,?,?,?,'pendiente',?)"
            )->execute([$idIns, $idReq, $v['nombre'], $nuevo, $v['mime'], $v['size'], $ahora]);
        }
    }
    recalcular_estatus($idIns);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($guardados as $g) {
        borrar_archivo($g);
    }
    throw $e;
}
foreach ($viejos as $v) {
    borrar_archivo($v ?: null);
}

json_out(['ok' => true, 'mensaje' => 'Documentos enviados. El docente los revisará de nuevo.']);
