<?php
// POST /api/admin_revisar.php  (JSON, requiere sesión + X-CSRF-Token)
//   {tipo:'documento', id_documento, estatus:'aprobado'|'rechazado'|'pendiente', observacion}
//   {tipo:'inscripcion', id_inscripcion, estatus:'rechazada'|'reabrir', observaciones}
require __DIR__ . '/_bootstrap.php';
exigir_metodo('POST');
$u = exigir_login();
$in = entrada_json();
$pdo = db();
$tipo = $in['tipo'] ?? '';

if ($tipo === 'documento') {
    $idDoc = (int)($in['id_documento'] ?? 0);
    $estatus = $in['estatus'] ?? '';
    $obs = texto($in['observacion'] ?? '', 500);
    if (!in_array($estatus, ['aprobado', 'rechazado', 'pendiente'], true)) {
        throw new ApiError('Estatus no válido');
    }
    if ($estatus === 'rechazado' && $obs === '') {
        throw new ApiError('Escribe el motivo del rechazo para que el alumno sepa qué corregir.');
    }
    $st = $pdo->prepare(
        'SELECT d.id_documento, d.id_inscripcion, i.id_club FROM documentos d
           JOIN inscripciones i ON i.id_inscripcion = d.id_inscripcion WHERE d.id_documento = ?'
    );
    $st->execute([$idDoc]);
    $d = $st->fetch();
    if (!$d || !puede_ver_club($u, (int)$d['id_club'])) {
        throw new ApiError('Documento no encontrado', 404);
    }
    $pdo->prepare('UPDATE documentos SET estatus = ?, observacion = ?, revisado_por = ?, fecha_revision = ? WHERE id_documento = ?')
        ->execute([$estatus, $estatus === 'aprobado' ? null : ($obs ?: null), $u['id'], ahora(), $idDoc]);
    $pdo->prepare('UPDATE inscripciones SET revisado_por = ? WHERE id_inscripcion = ?')->execute([$u['id'], $d['id_inscripcion']]);
    recalcular_estatus((int)$d['id_inscripcion']);
    $idIns = (int)$d['id_inscripcion'];
} elseif ($tipo === 'inscripcion') {
    $idIns = (int)($in['id_inscripcion'] ?? 0);
    $accion = $in['estatus'] ?? '';
    $obs = texto($in['observaciones'] ?? '', 1000);
    $st = $pdo->prepare('SELECT id_club FROM inscripciones WHERE id_inscripcion = ?');
    $st->execute([$idIns]);
    $row = $st->fetch();
    if (!$row || !puede_ver_club($u, (int)$row['id_club'])) {
        throw new ApiError('Inscripción no encontrada', 404);
    }
    if ($accion === 'rechazada') {
        if ($obs === '') {
            throw new ApiError('Escribe el motivo por el que se rechaza la inscripción.');
        }
        $pdo->prepare("UPDATE inscripciones SET estatus = 'rechazada', observaciones = ?, revisado_por = ?, fecha_actualizacion = ? WHERE id_inscripcion = ?")
            ->execute([$obs, $u['id'], ahora(), $idIns]);
    } elseif ($accion === 'reabrir') {
        $pdo->prepare("UPDATE inscripciones SET estatus = 'pendiente', observaciones = NULL, revisado_por = ?, fecha_actualizacion = ? WHERE id_inscripcion = ?")
            ->execute([$u['id'], ahora(), $idIns]);
        recalcular_estatus($idIns);
    } else {
        throw new ApiError('Acción no válida');
    }
} else {
    throw new ApiError('Tipo no válido');
}

$st = $pdo->prepare('SELECT estatus FROM inscripciones WHERE id_inscripcion = ?');
$st->execute([$idIns]);
json_out(['ok' => true, 'estatus_inscripcion' => $st->fetchColumn()]);
