<?php
/**
 * Crea (o actualiza la contraseña de) un docente o administrador.
 * Solo se puede ejecutar desde la terminal, nunca desde el navegador.
 *
 * Uso:
 *   php database/crear_usuario.php <usuario> "<Nombre completo>" <admin|docente> [clubes] [--password=...]
 *
 * Ejemplos:
 *   php database/crear_usuario.php direccion "Dirección del Plantel" admin
 *   php database/crear_usuario.php rmartinez "Ing. Roberto Martínez" docente robotica
 *   php database/crear_usuario.php jsolis "Javier Solís" docente basquet,musica
 *
 * En XAMPP (Windows) usa:  C:\xampp\php\php.exe database\crear_usuario.php ...
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$args = array_slice($argv, 1);
$password = null;
foreach ($args as $k => $a) {
    if (str_starts_with($a, '--password=')) {
        $password = substr($a, 11);
        unset($args[$k]);
    }
}
$args = array_values($args);

if (count($args) < 3 || !in_array($args[2], ['admin', 'docente'], true)) {
    fwrite(STDERR, "Uso: php database/crear_usuario.php <usuario> \"<Nombre>\" <admin|docente> [club1,club2] [--password=...]\n");
    exit(1);
}
[$usuario, $nombre, $rol] = $args;
$clubes = isset($args[3]) ? array_filter(array_map('trim', explode(',', $args[3]))) : [];

if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $usuario)) {
    fwrite(STDERR, "El usuario solo puede tener letras, números, punto, guion y guion bajo (3 a 50 caracteres).\n");
    exit(1);
}

if ($password === null) {
    fwrite(STDOUT, "Contraseña (mínimo 8 caracteres; se verá mientras la escribes): ");
    $password = trim((string)fgets(STDIN));
}
if (strlen($password) < 8) {
    fwrite(STDERR, "La contraseña debe tener al menos 8 caracteres.\n");
    exit(1);
}

define('CBTIS_CLI', true);
require __DIR__ . '/../api/_bootstrap.php';
$pdo = db();
$hash = password_hash($password, PASSWORD_DEFAULT);

$st = $pdo->prepare('SELECT id_usuario FROM usuarios_portal WHERE usuario = ?');
$st->execute([$usuario]);
$id = $st->fetchColumn();
if ($id) {
    $pdo->prepare('UPDATE usuarios_portal SET nombre = ?, password_hash = ?, rol = ?, activo = 1, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_usuario = ?')
        ->execute([$nombre, $hash, $rol, $id]);
    echo "Usuario '{$usuario}' actualizado.\n";
} else {
    $pdo->prepare('INSERT INTO usuarios_portal (usuario, nombre, password_hash, rol) VALUES (?,?,?,?)')
        ->execute([$usuario, $nombre, $hash, $rol]);
    $id = $pdo->lastInsertId();
    echo "Usuario '{$usuario}' creado ({$rol}).\n";
}

if ($rol === 'docente' && $clubes) {
    $pdo->prepare('DELETE FROM club_docentes WHERE id_usuario = ?')->execute([$id]);
    foreach ($clubes as $slug) {
        $q = $pdo->prepare('SELECT id_club FROM clubes WHERE slug = ?');
        $q->execute([$slug]);
        $idClub = $q->fetchColumn();
        if (!$idClub) {
            fwrite(STDERR, "  ! El club '{$slug}' no existe (disponibles: robotica, musica, basquet). Se omitió.\n");
            continue;
        }
        $pdo->prepare('INSERT INTO club_docentes (id_club, id_usuario) VALUES (?,?)')->execute([$idClub, $id]);
        echo "  asignado al club: {$slug}\n";
    }
}
