<?php
// GET /api/admin_inscripciones.php?club=slug&estatus=pendiente&q=texto
// Bandeja de papelería para docentes (solo sus clubes) y administradores (todos).
require __DIR__ . '/_bootstrap.php';
exigir_metodo('GET');
$u = exigir_login();
$pdo = db();

$permitidos = clubes_permitidos($u); // null = todos

$sqlClubes = 'SELECT id_club, slug, nombre FROM clubes WHERE activo = 1';
$params = [];
if ($permitidos !== null) {
    if (!$permitidos) {
        json_out(['ok' => true, 'clubes' => [], 'inscripciones' => [], 'resumen' => ['total' => 0, 'pendiente' => 0, 'incompleta' => 0, 'aprobada' => 0, 'rechazada' => 0]]);
    }
    $sqlClubes .= ' AND id_club IN (' . implode(',', array_fill(0, count($permitidos), '?')) . ')';
    $params = $permitidos;
}
$st = $pdo->prepare($sqlClubes . ' ORDER BY nombre');
$st->execute($params);
$clubes = $st->fetchAll();
$idsClubes = array_map(fn($c) => (int)$c['id_club'], $clubes);

$where = ['i.id_club IN (' . implode(',', array_fill(0, count($idsClubes), '?')) . ')'];
$p = $idsClubes;

$slug = texto($_GET['club'] ?? '', 40);
if ($slug !== '') {
    $where[] = 'c.slug = ?';
    $p[] = $slug;
}
$estatus = texto($_GET['estatus'] ?? '', 20);
if (in_array($estatus, ['pendiente', 'incompleta', 'aprobada', 'rechazada'], true)) {
    $where[] = 'i.estatus = ?';
    $p[] = $estatus;
}
$q = texto($_GET['q'] ?? '', 60);
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(i.nombre_alumno LIKE ? OR i.matricula LIKE ? OR i.folio LIKE ?)';
    array_push($p, $like, $like, $like);
}

$st = $pdo->prepare(
    'SELECT i.id_inscripcion, i.id_club, i.folio, i.matricula, i.nombre_alumno, i.grupo, i.correo, i.telefono_tutor,
            i.estatus, i.observaciones, i.fecha_creacion, i.fecha_actualizacion, c.nombre AS club, c.slug
       FROM inscripciones i JOIN clubes c ON c.id_club = i.id_club
      WHERE ' . implode(' AND ', $where) . '
      ORDER BY i.fecha_creacion DESC
      LIMIT 300'
);
$st->execute($p);
$filas = $st->fetchAll();

$inscripciones = [];
foreach ($filas as $f) {
    $inscripciones[] = [
        'id'            => (int)$f['id_inscripcion'],
        'folio'         => $f['folio'],
        'matricula'     => $f['matricula'],
        'nombre'        => $f['nombre_alumno'],
        'grupo'         => $f['grupo'],
        'correo'        => $f['correo'],
        'telefono'      => $f['telefono_tutor'],
        'estatus'       => $f['estatus'],
        'observaciones' => $f['observaciones'],
        'fecha'         => $f['fecha_creacion'],
        'actualizacion' => $f['fecha_actualizacion'],
        'club'          => $f['club'],
        'club_slug'     => $f['slug'],
        'documentos'    => detalle_documentos((int)$f['id_inscripcion'], (int)$f['id_club']),
    ];
}

// Resumen general (sin filtros de búsqueda), solo de los clubes visibles
$st = $pdo->prepare(
    'SELECT estatus, COUNT(*) AS n FROM inscripciones WHERE id_club IN (' . implode(',', array_fill(0, count($idsClubes), '?')) . ') GROUP BY estatus'
);
$st->execute($idsClubes);
$resumen = ['total' => 0, 'pendiente' => 0, 'incompleta' => 0, 'aprobada' => 0, 'rechazada' => 0];
foreach ($st->fetchAll() as $r) {
    $resumen[$r['estatus']] = (int)$r['n'];
    $resumen['total'] += (int)$r['n'];
}

json_out([
    'ok' => true,
    'clubes' => array_map(fn($c) => ['slug' => $c['slug'], 'nombre' => $c['nombre']], $clubes),
    'inscripciones' => $inscripciones,
    'resumen' => $resumen,
]);
