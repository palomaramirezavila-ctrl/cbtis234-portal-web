<?php
// GET /api/clubes.php  → clubes activos con los documentos que pide cada uno (público)
require __DIR__ . '/_bootstrap.php';
exigir_metodo('GET');

$pdo = db();
$clubes = $pdo->query('SELECT id_club, slug, nombre FROM clubes WHERE activo = 1 ORDER BY id_club')->fetchAll();
$reqs = $pdo->query('SELECT id_club, clave, nombre, descripcion, obligatorio FROM club_requisitos ORDER BY orden, id_requisito')->fetchAll();

$porClub = [];
foreach ($reqs as $r) {
    $porClub[$r['id_club']][] = [
        'clave'       => $r['clave'],
        'nombre'      => $r['nombre'],
        'descripcion' => $r['descripcion'],
        'obligatorio' => (bool)$r['obligatorio'],
    ];
}
$out = [];
foreach ($clubes as $c) {
    $out[] = [
        'slug'       => $c['slug'],
        'nombre'     => $c['nombre'],
        'requisitos' => $porClub[$c['id_club']] ?? [],
    ];
}
json_out([
    'ok' => true,
    'clubes' => $out,
    'max_mb' => intdiv(config()['max_file_bytes'], 1048576),
]);
