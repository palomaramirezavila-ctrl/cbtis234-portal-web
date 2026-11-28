<?php
// Configuración del módulo de papelería.
// Cada valor puede sobreescribirse con variables de entorno (útil en el servidor de producción).

return [
    'db' => [
        'driver' => getenv('CBTIS_DB_DRIVER') ?: 'mysql',   // 'mysql' (normal) | 'sqlite' (solo pruebas)
        'host'   => getenv('CBTIS_DB_HOST') ?: 'localhost',
        'name'   => getenv('CBTIS_DB_NAME') ?: 'cbtis234_db',
        'user'   => getenv('CBTIS_DB_USER') ?: 'root',
        'pass'   => getenv('CBTIS_DB_PASS') !== false ? getenv('CBTIS_DB_PASS') : '',
        'sqlite' => getenv('CBTIS_DB_SQLITE') ?: '',
    ],

    // Carpeta donde se guardan los archivos. En producción lo ideal es una carpeta
    // FUERA de la carpeta pública del servidor (ver README).
    'upload_dir' => getenv('CBTIS_UPLOAD_DIR') ?: dirname(__DIR__) . '/storage/papeleria',

    // Tamaño máximo por archivo (bytes)
    'max_file_bytes' => 3 * 1024 * 1024,

    // Tipos permitidos (se verifica el contenido real del archivo, no solo la extensión)
    'tipos_permitidos' => [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
    ],

    // Orígenes que pueden llamar a la API desde otro puerto/dominio (con cookies).
    // Si usas el proxy de Vite (npm run dev) no hace falta, porque todo es mismo origen.
    'allowed_origins' => array_filter(array_map('trim', explode(',',
        getenv('CBTIS_ALLOWED_ORIGINS') ?: 'http://localhost:5173,http://127.0.0.1:5173'
    ))),

    // Bloqueo de cuenta tras intentos fallidos de login
    'login_max_intentos'   => 5,
    'login_bloqueo_minutos' => 10,
];
