# Módulo de papelería de clubes — CBTis 234

Al inscribirse a un club, el alumno sube sus documentos (PDF/JPG/PNG). El docente responsable
los recibe en el **Panel Admin → Papelería de Clubes**, los ve, los aprueba o rechaza con motivo,
y el alumno consulta el resultado con su **folio + matrícula** y puede reenviar lo rechazado.

## Instalar (XAMPP)

1. Copia la carpeta del proyecto a `C:\xampp\htdocs\cbtis234-web\` (misma carpeta que ya usas).
2. En **phpMyAdmin** → base `cbtis234_db` → pestaña **SQL** → pega y ejecuta `database/schema.sql`.
3. Crea las cuentas de docentes (desde la terminal, en la carpeta del proyecto):
   ```
   C:\xampp\php\php.exe database\crear_usuario.php direccion "Dirección del Plantel" admin
   C:\xampp\php\php.exe database\crear_usuario.php rmartinez "Ing. Roberto Martínez" docente programacion
   C:\xampp\php\php.exe database\crear_usuario.php jsolis "Javier Solís" docente musica
   ```
   Te pide la contraseña (mín. 8 caracteres). Clubes: `arte`, `fotografia`, `volleyball`, `basquet`, `tocho`, `carrera`, `musica`, `maquillaje`, `danza`, `programacion`, `huellitas`.
   - `admin` ve la papelería de todos los clubes; `docente` solo la de sus clubes.
   - Volver a ejecutar el comando con el mismo usuario cambia su contraseña/clubes.
4. Desarrollo: `npm install` y `npm run dev`. Vite redirige `/api` hacia XAMPP (ver `vite.config.js`;
   si tu carpeta no se llama `cbtis234-web`, ajusta `PHP_PATH`).
5. Reinicia Apache una vez (para que tome `api/.htaccess` con los límites de subida).

## Cambios respecto a la versión anterior

- La contraseña del admin ya **no está en el JavaScript** (`cbtis234` era visible para cualquiera).
  Ahora el login es con usuario + contraseña validados en el servidor, con sesión segura y bloqueo
  de 10 min tras 5 intentos fallidos.
- Se quitó `<?php include("conexion.php"); ?>` de `index.html` (no se usaba y estorba al publicar).
- Los textos que escriben los usuarios se escapan antes de mostrarse (evita inyección de HTML/JS).

## Para publicarlo en un dominio real (toda la prepa)

- **Usa HTTPS** (los documentos incluyen CURP y datos de menores). Con HTTPS la cookie de sesión se marca `Secure` sola.
- Sirve el sitio compilado (`npm run build` → `dist/`) y la carpeta `api/` bajo el **mismo dominio**
  (por ejemplo `https://cbtis234.mx/` y `https://cbtis234.mx/api/`).
- **Mueve los archivos fuera de la carpeta pública**: define la variable de entorno
  `CBTIS_UPLOAD_DIR=/ruta/privada/papeleria`. (Por defecto van en `storage/papeleria/`, protegida con `.htaccess`, que solo funciona en Apache.)
- Crea un **usuario de MySQL propio** (no `root` sin contraseña) y pásalo con `CBTIS_DB_USER` / `CBTIS_DB_PASS` / `CBTIS_DB_NAME`.
- Haz **respaldos** de la base de datos y de la carpeta de archivos.
- Un docente que deje de trabajar: desactívalo con `UPDATE usuarios_portal SET activo = 0 WHERE usuario = '...';`.
- Para cambiar los documentos que pide un club, edita la tabla `club_requisitos` (phpMyAdmin).

## Pendiente (no incluido)

El **Muro de Avisos** y el **Buzón de Cartas a Dirección** siguen funcionando como antes: lo que se
publica o envía solo vive en la pantalla y se pierde al recargar. Para uso real conviene guardarlos
en la base de datos igual que la papelería.
