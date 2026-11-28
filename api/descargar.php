<?php
// GET /api/descargar.php?id=<id_documento>[&descargar=1]
// Entrega un documento SOLO a docentes/admin con permiso sobre ese club.
require __DIR__ . '/_bootstrap.php';
exigir_metodo('GET');
$u = exigir_login();

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare(
    'SELECT d.archivo, d.mime, d.nombre_original, i.id_club
       FROM documentos d JOIN inscripciones i ON i.id_inscripcion = d.id_inscripcion
      WHERE d.id_documento = ?'
);
$st->execute([$id]);
$d = $st->fetch();
if (!$d || !puede_ver_club($u, (int)$d['id_club'])) {
    throw new ApiError('Documento no encontrado', 404);
}
if (!preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $d['archivo'])) {
    throw new ApiError('Documento no encontrado', 404);
}
$ruta = config()['upload_dir'] . '/' . $d['archivo'];
if (!is_file($ruta)) {
    throw new ApiError('El archivo ya no está disponible en el servidor', 404);
}

$disposicion = isset($_GET['descargar']) ? 'attachment' : 'inline';
$nombreSeguro = str_replace(['"', "\r", "\n"], '', $d['nombre_original']);

header('Content-Type: ' . $d['mime']);
header('Content-Length: ' . filesize($ruta));
header("Content-Disposition: {$disposicion}; filename=\"{$nombreSeguro}\"; filename*=UTF-8''" . rawurlencode($d['nombre_original']));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($ruta);
exit;
