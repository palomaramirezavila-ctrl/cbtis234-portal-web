<?php
// GET  /api/auth.php                      → usuario con sesión (o 401) + token CSRF
// POST /api/auth.php {accion:'login', usuario, password}
// POST /api/auth.php {accion:'logout'}    (requiere X-CSRF-Token)
require __DIR__ . '/_bootstrap.php';

if (metodo() === 'GET') {
    $u = usuario_actual();
    if (!$u) {
        throw new ApiError('Sin sesión', 401);
    }
    json_out(['ok' => true, 'usuario' => $u, 'csrf' => token_csrf()]);
}

exigir_metodo('POST');
$in = entrada_json();
$accion = $in['accion'] ?? '';

if ($accion === 'logout') {
    exigir_login();
    $_SESSION = [];
    session_destroy();
    json_out(['ok' => true]);
}

if ($accion !== 'login') {
    throw new ApiError('Acción no válida');
}

$cfg = config();
$usuario = texto($in['usuario'] ?? '', 50);
$password = (string)($in['password'] ?? '');
$pdo = db();

$st = $pdo->prepare('SELECT id_usuario, usuario, nombre, password_hash, rol, activo, intentos_fallidos, bloqueado_hasta FROM usuarios_portal WHERE usuario = ?');
$st->execute([$usuario]);
$u = $st->fetch();

if ($u && $u['bloqueado_hasta'] && $u['bloqueado_hasta'] > ahora()) {
    throw new ApiError('Cuenta bloqueada temporalmente por demasiados intentos. Intenta más tarde.', 429);
}

// Se verifica siempre un hash (aunque el usuario no exista) para no revelar qué usuarios existen
$hash = $u['password_hash'] ?? '$2y$10$usesomesillystringforsaleeOZ1xH9kO4mY9n3m0L0r5q5K1Qm6y2';
$valido = password_verify($password, $hash) && $u && (int)$u['activo'] === 1;

if (!$valido) {
    if ($u) {
        $n = (int)$u['intentos_fallidos'] + 1;
        $bloqueo = null;
        if ($n >= $cfg['login_max_intentos']) {
            $bloqueo = date('Y-m-d H:i:s', time() + $cfg['login_bloqueo_minutos'] * 60);
            $n = 0;
        }
        $pdo->prepare('UPDATE usuarios_portal SET intentos_fallidos = ?, bloqueado_hasta = ? WHERE id_usuario = ?')
            ->execute([$n, $bloqueo, $u['id_usuario']]);
    }
    usleep(500000);
    throw new ApiError('Usuario o contraseña incorrectos.', 401);
}

$pdo->prepare('UPDATE usuarios_portal SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_usuario = ?')
    ->execute([$u['id_usuario']]);

iniciar_sesion();
session_regenerate_id(true);
$_SESSION['usuario'] = [
    'id'      => (int)$u['id_usuario'],
    'usuario' => $u['usuario'],
    'nombre'  => $u['nombre'],
    'rol'     => $u['rol'],
];
$_SESSION['csrf'] = bin2hex(random_bytes(32));

json_out(['ok' => true, 'usuario' => $_SESSION['usuario'], 'csrf' => $_SESSION['csrf']]);
