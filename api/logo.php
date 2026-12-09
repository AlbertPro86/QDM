<?php
/**
 * CRM - API del logo (requiere editar Configuraciones)
 *
 * GET                       → estado actual (logos y tamaños)
 * POST (multipart)          → subir logo: campos `variante` (claro|oscuro) y `archivo`
 * POST (JSON)               → guardar tamaños: {alto_menu, alto_login}
 * DELETE ?variante=claro    → quitar el logo subido y volver al de Assets/
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/crm_config.php';
require_once __DIR__ . '/../includes/logo.php';

header('Content-Type: application/json; charset=utf-8');
if (!isAuthenticated()) jsonResponse(['error' => 'No autorizado'], 401);

$pdo = db();
$yo  = (int)$_SESSION['user_id'];

function guardarCfg(PDO $pdo, string $clave, string $valor): void {
    $pdo->prepare("INSERT INTO crm_configuraciones (clave, valor) VALUES (?, ?)
                   ON DUPLICATE KEY UPDATE valor = VALUES(valor), updated_at = NOW()")
        ->execute([$clave, $valor]);
}

function estado(): array {
    // Lectura fresca de la BD (crmConfig() cachea por request y quedaría desactualizado tras guardar)
    $cfg = db()->query("SELECT clave, valor FROM crm_configuraciones WHERE clave LIKE 'logo\_%'")->fetchAll(PDO::FETCH_KEY_PAIR);
    $claro = crmLogo('claro', $cfg); $oscuro = crmLogo('oscuro', $cfg);
    return [
        'claro'  => ['src' => $claro['src'],  'personalizado' => $claro['personalizado']],
        'oscuro' => ['src' => $oscuro['src'], 'personalizado' => $oscuro['personalizado']],
        'alto_menu'  => $claro['alto'],
        'alto_login' => $oscuro['alto'],
        'rango_menu'  => LOGO_ALTO_MENU_RANGO,
        'rango_login' => LOGO_ALTO_LOGIN_RANGO,
        'def_menu'  => LOGO_ALTO_MENU_DEF,
        'def_login' => LOGO_ALTO_LOGIN_DEF,
    ];
}

function borrarArchivo(string $ruta): void {
    if ($ruta !== '' && strpos($ruta, LOGO_DIR . '/') === 0 && strpos($ruta, '..') === false) {
        $f = BASE_PATH . '/' . $ruta;
        if (is_file($f)) @unlink($f);
    }
}

try {
switch ($_SERVER['REQUEST_METHOD']) {

case 'GET':
    jsonResponse(['success' => true, 'data' => estado()]);

case 'POST':
    // ── Subida de archivo ──
    if (!empty($_FILES['archivo'])) {
        $variante = ($_POST['variante'] ?? '') === 'oscuro' ? 'oscuro' : 'claro';
        $f = $_FILES['archivo'];
        if ($f['error'] !== UPLOAD_ERR_OK)  jsonResponse(['error' => 'No se pudo recibir el archivo.'], 422);
        if ($f['size'] > 2 * 1024 * 1024)   jsonResponse(['error' => 'El logo no puede pesar más de 2 MB.'], 422);

        $tmp  = $f['tmp_name'];
        $head = (string)file_get_contents($tmp, false, null, 0, 4096);
        $ext  = null;
        if (strncmp($head, "\x89PNG", 4) === 0)                             $ext = 'png';
        elseif (strncmp($head, "\xFF\xD8\xFF", 3) === 0)                    $ext = 'jpg';
        elseif (strncmp($head, 'RIFF', 4) === 0 && substr($head, 8, 4) === 'WEBP') $ext = 'webp';
        elseif (stripos($head, '<svg') !== false || stripos($head, '<?xml') === 0) {
            $svg = (string)file_get_contents($tmp);
            if (stripos($svg, '<svg') === false) jsonResponse(['error' => 'El archivo SVG no es válido.'], 422);
            // Un SVG abierto directamente puede ejecutar scripts: se rechazan los que los traen
            if (preg_match('/<script|<foreignObject|\son[a-z]+\s*=|javascript:/i', $svg)) {
                jsonResponse(['error' => 'Ese SVG contiene scripts y no se puede usar. Expórtalo de nuevo como SVG limpio o usa PNG.'], 422);
            }
            $ext = 'svg';
        }
        if (!$ext) jsonResponse(['error' => 'Formato no permitido. Usa PNG, JPG, WEBP o SVG.'], 422);

        $dir = BASE_PATH . '/' . LOGO_DIR;
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) jsonResponse(['error' => 'No se pudo crear la carpeta de logos.'], 500);
        // Solo imágenes: sin ejecución de PHP en esta carpeta
        if (!is_file($dir . '/.htaccess')) {
            @file_put_contents($dir . '/.htaccess', "php_flag engine off\nRemoveHandler .php .phtml .php5\nOptions -ExecCGI -Indexes\n");
        }

        $nombre = 'logo_' . $variante . '_' . time() . '.' . $ext;
        if (!move_uploaded_file($tmp, $dir . '/' . $nombre)) jsonResponse(['error' => 'No se pudo guardar el archivo.'], 500);

        $claveCfg = $variante === 'oscuro' ? 'logo_oscuro' : 'logo_claro';
        borrarArchivo(crmConfig($claveCfg));
        guardarCfg($pdo, $claveCfg, LOGO_DIR . '/' . $nombre);
        logActivity($yo, 'editar', 'crm_configuraciones', null, "Logo ($variante) actualizado");
        jsonResponse(['success' => true, 'data' => estado()]);
    }

    // ── Tamaños ──
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    if (isset($in['alto_menu']))  guardarCfg($pdo, 'logo_alto_menu',  (string)max(LOGO_ALTO_MENU_RANGO[0],  min(LOGO_ALTO_MENU_RANGO[1],  (int)$in['alto_menu'])));
    if (isset($in['alto_login'])) guardarCfg($pdo, 'logo_alto_login', (string)max(LOGO_ALTO_LOGIN_RANGO[0], min(LOGO_ALTO_LOGIN_RANGO[1], (int)$in['alto_login'])));
    logActivity($yo, 'editar', 'crm_configuraciones', null, 'Tamaño del logo actualizado');
    jsonResponse(['success' => true, 'data' => estado()]);

case 'DELETE':
    $variante = ($_GET['variante'] ?? '') === 'oscuro' ? 'oscuro' : 'claro';
    $claveCfg = $variante === 'oscuro' ? 'logo_oscuro' : 'logo_claro';
    borrarArchivo(crmConfig($claveCfg));
    guardarCfg($pdo, $claveCfg, '');
    logActivity($yo, 'editar', 'crm_configuraciones', null, "Logo ($variante) restablecido");
    jsonResponse(['success' => true, 'data' => estado()]);
}
jsonResponse(['error' => 'Método no permitido'], 405);

} catch (PDOException $e) {
    jsonResponse(['error' => APP_DEBUG ? $e->getMessage() : 'Error de base de datos.'], 500);
}
