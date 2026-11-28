<?php
// POST /api/estatus.php  {folio, matricula}
// El alumno consulta el estado de su inscripción y de cada documento.
require __DIR__ . '/_bootstrap.php';
exigir_metodo('POST');

$in = entrada_json();
$folio = strtoupper(texto($in['folio'] ?? '', 16));
$matricula = strtoupper(texto($in['matricula'] ?? '', 20));

$st = db()->prepare(
    'SELECT i.id_inscripcion, i.id_club, i.folio, i.nombre_alumno, i.grupo, i.estatus, i.observaciones,
            i.fecha_creacion, i.fecha_actualizacion, c.nombre AS club
       FROM inscripciones i JOIN clubes c ON c.id_club = i.id_club
      WHERE i.folio = ? AND i.matricula = ?'
);
$st->execute([$folio, $matricula]);
$ins = $st->fetch();
if (!$ins) {
    usleep(400000); // frena intentos de adivinar folios
    throw new ApiError('No encontramos una inscripción con ese folio y matrícula.', 404);
}

$docs = detalle_documentos((int)$ins['id_inscripcion'], (int)$ins['id_club']);
foreach ($docs as &$d) {
    unset($d['id_documento']); // el alumno no necesita ids internos
    $d['puede_resubir'] = in_array($d['estatus'], ['faltante', 'rechazado'], true) && $ins['estatus'] !== 'rechazada';
}
unset($d);

json_out([
    'ok' => true,
    'inscripcion' => [
        'folio'         => $ins['folio'],
        'club'          => $ins['club'],
        'nombre'        => $ins['nombre_alumno'],
        'grupo'         => $ins['grupo'],
        'estatus'       => $ins['estatus'],
        'observaciones' => $ins['observaciones'],
        'fecha'         => $ins['fecha_creacion'],
        'actualizacion' => $ins['fecha_actualizacion'],
        'documentos'    => $docs,
    ],
]);
