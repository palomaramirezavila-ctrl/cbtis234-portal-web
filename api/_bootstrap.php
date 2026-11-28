<?php
// Utilidades compartidas por todos los endpoints de la API de papelería.
declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

class ApiError extends Exception
{
    public int $status;
    public function __construct(string $message, int $status = 400)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

function config(): array
{
    static $cfg = null;
    return $cfg ??= require __DIR__ . '/config.php';
}

function json_out($data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

set_exception_handler(function (Throwable $e) {
    if ($e instanceof ApiError) {
        json_out(['ok' => false, 'error' => $e->getMessage()], $e->status);
    }
    error_log('[cbtis234 api] ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    json_out(['ok' => false, 'error' => 'Error interno del servidor. Intenta de nuevo más tarde.'], 500);
});

// ---------- CORS (solo orígenes de la lista blanca, con cookies) ----------
function aplicar_cors(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && in_array($origin, config()['allowed_origins'], true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Vary: Origin');
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}
aplicar_cors();

// ---------- Base de datos ----------
function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $c = config()['db'];
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    if ($c['driver'] === 'sqlite') {
        $pdo = new PDO('sqlite:' . $c['sqlite'], null, null, $opts);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $opts[PDO::ATTR_EMULATE_PREPARES] = false;
        $pdo = new PDO(
            "mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4",
            $c['user'],
            $c['pass'],
            $opts
        );
    }
    return $pdo;
}

function ahora(): string
{
    return date('Y-m-d H:i:s');
}

// ---------- Entrada ----------
function metodo(): string
{
    return $_SERVER['REQUEST_METHOD'] ?? 'GET';
}

function exigir_metodo(string ...$permitidos): void
{
    if (!in_array(metodo(), $permitidos, true)) {
        throw new ApiError('Método no permitido', 405);
    }
}

function entrada_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new ApiError('Cuerpo JSON inválido');
    }
    return $data;
}

function texto($valor, int $max): string
{
    $s = trim((string)($valor ?? ''));
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $s) ?? '';
    return mb_substr($s, 0, $max);
}

// ---------- Sesión y autenticación ----------
function iniciar_sesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('cbtis234_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function usuario_actual(): ?array
{
    iniciar_sesion();
    return $_SESSION['usuario'] ?? null;
}

function token_csrf(): string
{
    iniciar_sesion();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Exige sesión iniciada (y token CSRF en peticiones que modifican datos). */
function exigir_login(): array
{
    $u = usuario_actual();
    if (!$u) {
        throw new ApiError('Sesión no iniciada o expirada', 401);
    }
    if (metodo() !== 'GET') {
        $enviado = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!hash_equals(token_csrf(), (string)$enviado)) {
            throw new ApiError('Token de seguridad inválido. Recarga la página.', 403);
        }
    }
    return $u;
}

/** Devuelve null si el usuario ve todos los clubes (admin) o la lista de id_club permitidos. */
function clubes_permitidos(array $u): ?array
{
    if ($u['rol'] === 'admin') {
        return null;
    }
    $st = db()->prepare('SELECT id_club FROM club_docentes WHERE id_usuario = ?');
    $st->execute([$u['id']]);
    return array_map('intval', array_column($st->fetchAll(), 'id_club'));
}

function puede_ver_club(array $u, int $idClub): bool
{
    $perm = clubes_permitidos($u);
    return $perm === null || in_array($idClub, $perm, true);
}

// ---------- Archivos ----------
function validar_archivo(array $f, string $nombreRequisito): array
{
    $cfg = config();
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new ApiError("«{$nombreRequisito}»: el archivo es demasiado grande (máximo " . intdiv($cfg['max_file_bytes'], 1048576) . ' MB).', 413);
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new ApiError("«{$nombreRequisito}»: no se pudo recibir el archivo. Inténtalo otra vez.");
    }
    if ($f['size'] <= 0 || $f['size'] > $cfg['max_file_bytes']) {
        throw new ApiError("«{$nombreRequisito}»: el archivo debe pesar menos de " . intdiv($cfg['max_file_bytes'], 1048576) . ' MB.', 413);
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        throw new ApiError("«{$nombreRequisito}»: archivo inválido.");
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($f['tmp_name']);
    $permitidos = $cfg['tipos_permitidos'];
    if (!isset($permitidos[$mime])) {
        throw new ApiError("«{$nombreRequisito}»: solo se aceptan archivos PDF, JPG o PNG.", 415);
    }
    $nombre = basename(str_replace('\\', '/', (string)$f['name']));
    $nombre = preg_replace('/[^\p{L}\p{N}\.\-_ ()]/u', '_', $nombre) ?? 'documento';
    $nombre = mb_substr($nombre, 0, 150);
    return ['mime' => $mime, 'ext' => $permitidos[$mime], 'size' => (int)$f['size'], 'nombre' => $nombre, 'tmp' => $f['tmp_name']];
}

/** Mueve un archivo validado a la carpeta privada. Devuelve el nombre guardado. */
function guardar_archivo(array $v): string
{
    $dir = config()['upload_dir'];
    if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('No se pudo crear la carpeta de archivos');
    }
    $nombre = bin2hex(random_bytes(16)) . '.' . $v['ext'];
    $destino = $dir . '/' . $nombre;
    $ok = is_uploaded_file($v['tmp']) ? move_uploaded_file($v['tmp'], $destino) : rename($v['tmp'], $destino);
    if (!$ok) {
        throw new RuntimeException('No se pudo guardar el archivo');
    }
    @chmod($destino, 0640);
    return $nombre;
}

function borrar_archivo(?string $nombre): void
{
    if ($nombre && preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $nombre)) {
        @unlink(config()['upload_dir'] . '/' . $nombre);
    }
}

/** Detecta cuando el POST excede post_max_size (PHP descarta $_POST y $_FILES sin avisar). */
function verificar_tamano_post(): void
{
    $len = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    $lim = ini_get('post_max_size');
    $bytes = (int)$lim;
    switch (strtolower(substr($lim, -1))) {
        case 'g': $bytes *= 1024;
        // no break
        case 'm': $bytes *= 1024;
        // no break
        case 'k': $bytes *= 1024;
    }
    if ($bytes > 0 && $len > $bytes) {
        throw new ApiError('Los archivos juntos son demasiado pesados. Reduce el tamaño de los documentos.', 413);
    }
}

// ---------- Lógica de inscripciones ----------
function recalcular_estatus(int $idInscripcion): void
{
    $pdo = db();
    $ins = $pdo->prepare('SELECT id_club, estatus FROM inscripciones WHERE id_inscripcion = ?');
    $ins->execute([$idInscripcion]);
    $fila = $ins->fetch();
    if (!$fila || $fila['estatus'] === 'rechazada') {
        return; // "rechazada" solo la cambia manualmente un docente
    }
    $req = $pdo->prepare('SELECT id_requisito FROM club_requisitos WHERE id_club = ? AND obligatorio = 1');
    $req->execute([$fila['id_club']]);
    $obligatorios = array_map('intval', array_column($req->fetchAll(), 'id_requisito'));

    $d = $pdo->prepare('SELECT id_requisito, estatus FROM documentos WHERE id_inscripcion = ?');
    $d->execute([$idInscripcion]);
    $docs = [];
    $hayRechazado = false;
    foreach ($d->fetchAll() as $row) {
        $docs[(int)$row['id_requisito']] = $row['estatus'];
        if ($row['estatus'] === 'rechazado') {
            $hayRechazado = true;
        }
    }
    $todosAprobados = true;
    foreach ($obligatorios as $idReq) {
        if (($docs[$idReq] ?? null) !== 'aprobado') {
            $todosAprobados = false;
            break;
        }
    }
    $nuevo = $hayRechazado ? 'incompleta' : ($todosAprobados ? 'aprobada' : 'pendiente');
    $pdo->prepare('UPDATE inscripciones SET estatus = ?, fecha_actualizacion = ? WHERE id_inscripcion = ?')
        ->execute([$nuevo, ahora(), $idInscripcion]);
}

/** Requisitos del club con el documento (si existe) de la inscripción. Nunca expone la ruta del archivo. */
function detalle_documentos(int $idInscripcion, int $idClub): array
{
    $pdo = db();
    $st = $pdo->prepare(
        'SELECT r.id_requisito, r.clave, r.nombre, r.descripcion, r.obligatorio,
                d.id_documento, d.nombre_original, d.mime, d.tamano, d.estatus AS doc_estatus,
                d.observacion, d.fecha_subida
           FROM club_requisitos r
           LEFT JOIN documentos d ON d.id_requisito = r.id_requisito AND d.id_inscripcion = ?
          WHERE r.id_club = ?
          ORDER BY r.orden, r.id_requisito'
    );
    $st->execute([$idInscripcion, $idClub]);
    return array_map(function ($r) {
        return [
            'id_requisito' => (int)$r['id_requisito'],
            'clave'        => $r['clave'],
            'nombre'       => $r['nombre'],
            'descripcion'  => $r['descripcion'],
            'obligatorio'  => (bool)$r['obligatorio'],
            'id_documento' => $r['id_documento'] !== null ? (int)$r['id_documento'] : null,
            'archivo'      => $r['nombre_original'],
            'mime'         => $r['mime'],
            'tamano'       => $r['tamano'] !== null ? (int)$r['tamano'] : null,
            'estatus'      => $r['doc_estatus'] ?? 'faltante',
            'observacion'  => $r['observacion'],
            'fecha_subida' => $r['fecha_subida'],
        ];
    }, $st->fetchAll());
}
