<?php
/**
 * CRM - Roles y permisos por módulo
 *
 * Cada rol tiene, por módulo, un nivel de acceso:
 *   0 = Sin acceso · 1 = Ver · 2 = Editar
 * Los roles con es_admin = 1 tienen acceso total y son los únicos que
 * gestionan usuarios y roles.
 *
 * El control es central: requireAuth() valida la página actual e
 * isAuthenticated() valida la API actual (GET = ver; POST/PUT/DELETE = editar).
 */

const PERM_NINGUNO = 0;
const PERM_VER     = 1;
const PERM_EDITAR  = 2;

/**
 * Módulos del CRM: clave => [etiqueta, descripción, páginas]
 */
function permModulos(): array {
    return [
        'dashboard'       => ['Dashboard',          'Panel operativo y resumen del mes',                 ['dashboard']],
        'leads'           => ['Gestión de Leads',   'Prospectos y pipeline comercial',                   ['leads']],
        'solicitudes'     => ['Solicitudes Web',    'Formularios recibidos desde el sitio web',          ['solicitudes_web']],
        'chat'            => ['Chat en Vivo',       'Conversaciones con visitantes del sitio',           ['chat']],
        'clientes'        => ['Área de Clientes',   'Clientes, contactos, servicios, notas y archivos',  ['clientes', 'cliente_detalle']],
        'ordenes'         => ['Orden de Compra',    'Cotizaciones, cuentas de cobro y órdenes',          ['cotizaciones', 'cotizador', 'cotizacion_vista', 'orden_compra']],
        'mensajes'        => ['Mensajes',           'Plantillas de mensajes de WhatsApp',                ['mensajes']],
        'email'           => ['Email Marketing',    'Campañas y envíos de correo',                       ['email_marketing']],
        'tareas'          => ['Tareas',             'Tareas del equipo',                                 ['tareas']],
        'agenda'          => ['Agenda',             'Tablero de agenda y pendientes',                    ['agenda']],
        'finanzas'        => ['Núcleo Financiero',  'Ingresos, egresos y facturación',                   ['finanzas', 'facturacion']],
        'proveedores'     => ['Proveedores',        'Proveedores y sus servicios',                       ['proveedores']],
        'plantillas'      => ['Plantillas',         'Plantillas de documentos y facturas',               ['plantillas_factura']],
        'servicios'       => ['Servicios',          'Catálogo de servicios y paquetes',                  ['servicios']],
        'blog'            => ['Blog · Stats',       'Estadísticas de visitas del blog',                  ['blog_stats']],
        'portal'          => ['Portal Cliente',     'Accesos de clientes al portal',                     ['portal_admin']],
        'archivo'         => ['Archivo',            'Gestor de archivos',                                ['archivo']],
        'configuraciones' => ['Configuraciones',    'Datos de empresa, correo y notificaciones',         ['configuraciones']],
        'mejoras'         => ['Mejoras',            'Registro de mejoras de la plataforma',              ['mejoras']],
    ];
}

/**
 * APIs: archivo => [módulos que permiten LEER, módulos que permiten ESCRIBIR]
 * Basta con tener el nivel en uno de los módulos listados.
 * Las APIs que no están aquí no se restringen (públicas, webhooks, cron).
 */
function permApis(): array {
    $lecturaComun = ['clientes', 'ordenes', 'finanzas', 'tareas', 'agenda', 'servicios', 'leads', 'mensajes', 'email', 'portal'];
    return [
        'agenda'                => [['agenda'], ['agenda']],
        'agenda_adjuntos'       => [['agenda'], ['agenda']],
        'archivo_manager'       => [['archivo'], ['archivo']],
        'blog_visitas'          => [['blog'], ['blog']],
        'chat'                  => [['chat'], ['chat']],
        'leads'                 => [['leads', 'finanzas', 'dashboard'], ['leads', 'chat']],
        'solicitudes_web'       => [['solicitudes'], ['solicitudes']],
        'clientes'              => [$lecturaComun, ['clientes']],
        'cliente_archivos'      => [['clientes'], ['clientes']],
        'cliente_contactos'     => [$lecturaComun, ['clientes']],
        'cliente_credenciales'  => [['clientes'], ['clientes']],
        'cliente_editor'        => [['clientes'], ['clientes']],
        'cliente_negocios'      => [['clientes'], ['clientes']],
        'cliente_notas'         => [['clientes'], ['clientes']],
        'cliente_notif_config'  => [['clientes'], ['clientes']],
        'cliente_rut'           => [['clientes'], ['clientes']],
        'cliente_servicios'     => [['clientes', 'finanzas'], ['clientes']],
        'cliente_servicios_all' => [['clientes', 'finanzas', 'dashboard'], ['clientes']],
        'renovar_servicios'     => [['clientes'], ['clientes']],
        'enviar_correo_cliente' => [['clientes', 'finanzas'], ['clientes', 'finanzas']],
        'enviar_adjunto'        => [['clientes'], ['clientes']],
        'enviar_notif_renovacion' => [['clientes'], ['clientes']],
        'cotizaciones'          => [['ordenes', 'finanzas', 'clientes'], ['ordenes']],
        'enviar_correo'         => [['ordenes'], ['ordenes']],
        'orden'                 => [['ordenes', 'clientes', 'servicios'], ['ordenes', 'clientes', 'servicios']],
        'enviar_orden'          => [['ordenes', 'clientes'], ['ordenes', 'clientes']],
        'mensajes_plantillas'   => [$lecturaComun, ['mensajes']],
        'email_marketing'       => [['email'], ['email']],
        'tareas'                => [['tareas', 'clientes', 'dashboard'], ['tareas', 'clientes']],
        'transacciones'         => [['finanzas', 'clientes', 'dashboard'], ['finanzas', 'clientes']],
        'upload_transaccion'    => [['finanzas', 'clientes'], ['finanzas', 'clientes']],
        'finanzas_clientes'     => [['finanzas'], ['finanzas']],
        'facturas'              => [['finanzas'], ['finanzas']],
        'proveedores'           => [['proveedores', 'finanzas', 'servicios'], ['proveedores']],
        'plantillas_factura'    => [['plantillas', 'ordenes', 'clientes', 'finanzas'], ['plantillas']],
        'servicios'             => [$lecturaComun, ['servicios']],
        'sub_servicios'         => [$lecturaComun, ['servicios']],
        'paquetes'              => [$lecturaComun, ['servicios']],
        'paquete_imagen'        => [['servicios'], ['servicios']],
        'portal_admin'          => [['portal', 'clientes'], ['portal', 'clientes']],
        'configuraciones'       => [null, ['configuraciones']],   // null = cualquier usuario puede leer
        'config_correo'         => [['configuraciones'], ['configuraciones']],
        'notificacion_resumen'  => [['dashboard', 'configuraciones'], ['dashboard', 'configuraciones']],
        'mejoras'               => [['mejoras'], ['mejoras']],
        'logo'                  => [['configuraciones'], ['configuraciones']],
    ];
}

/** Páginas/APIs reservadas a administradores */
function permSoloAdmin(): array {
    return ['usuarios', 'backup_db'];
}

/** Permisos por defecto de los roles que se crean en la migración */
function permRolesSemilla(): array {
    $todos = array_keys(permModulos());
    $editarTodo = array_fill_keys($todos, PERM_EDITAR);
    $verTodo    = array_fill_keys($todos, PERM_VER);

    $agente = $editarTodo;
    foreach (['finanzas', 'configuraciones', 'archivo'] as $m) $agente[$m] = PERM_NINGUNO;
    foreach (['proveedores', 'plantillas', 'blog', 'mejoras', 'servicios'] as $m) $agente[$m] = PERM_VER;

    $consulta = $verTodo;
    $consulta['configuraciones'] = PERM_NINGUNO;

    return [
        ['Administrador', 'Acceso total. Gestiona usuarios, roles y configuración.', 1, 1, $editarTodo],
        ['Agente',        'Equipo comercial: leads, clientes, órdenes y tareas.',    0, 0, $agente],
        ['Consulta',      'Solo lectura en todos los módulos.',                      0, 0, $consulta],
    ];
}

/**
 * Crea/actualiza las tablas necesarias (idempotente).
 */
function permMigrar(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS crm_roles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(80) NOT NULL,
        descripcion VARCHAR(255) DEFAULT NULL,
        es_admin TINYINT(1) NOT NULL DEFAULT 0,
        sistema TINYINT(1) NOT NULL DEFAULT 0,
        permisos TEXT DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uk_rol_nombre (nombre)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    try { $pdo->exec("ALTER TABLE usuarios ADD COLUMN rol_id INT DEFAULT NULL AFTER rol"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE usuarios ADD COLUMN telefono VARCHAR(30) DEFAULT NULL AFTER email"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE usuarios ADD COLUMN cargo VARCHAR(100) DEFAULT NULL AFTER telefono"); } catch (PDOException $e) {}

    if ((int)$pdo->query("SELECT COUNT(*) FROM crm_roles")->fetchColumn() === 0) {
        $ins = $pdo->prepare("INSERT INTO crm_roles (nombre, descripcion, es_admin, sistema, permisos) VALUES (?,?,?,?,?)");
        foreach (permRolesSemilla() as [$n, $d, $adm, $sis, $p]) {
            $ins->execute([$n, $d, $adm, $sis, json_encode($p)]);
        }
    }

    // Asignar rol a usuarios que aún no lo tienen (según el campo legado `rol`)
    $adminId  = $pdo->query("SELECT id FROM crm_roles WHERE es_admin = 1 ORDER BY sistema DESC, id LIMIT 1")->fetchColumn();
    $agenteId = $pdo->query("SELECT id FROM crm_roles WHERE es_admin = 0 ORDER BY (nombre = 'Agente') DESC, id LIMIT 1")->fetchColumn();
    if ($adminId)  $pdo->prepare("UPDATE usuarios SET rol_id = ? WHERE rol_id IS NULL AND rol = 'admin'")->execute([$adminId]);
    if ($agenteId) $pdo->prepare("UPDATE usuarios SET rol_id = ? WHERE rol_id IS NULL")->execute([$agenteId]);
}

/**
 * Datos del usuario en sesión (rol + permisos), leídos de la BD una vez por request.
 * Devuelve null si el usuario ya no existe o fue desactivado.
 */
function permUsuarioActual(bool $recargar = false): ?array {
    static $cache = false;
    if ($cache !== false && !$recargar) return $cache;
    $cache = null;
    if (empty($_SESSION['user_id'])) return null;

    $sql = "SELECT u.id, u.activo, u.rol_id, r.nombre AS rol_nombre, r.es_admin, r.permisos
            FROM usuarios u LEFT JOIN crm_roles r ON r.id = u.rol_id WHERE u.id = ? LIMIT 1";
    $pdo = db();
    try {
        $st = $pdo->prepare($sql); $st->execute([$_SESSION['user_id']]);
        $row = $st->fetch();
    } catch (PDOException $e) {
        permMigrar($pdo);
        $st = $pdo->prepare($sql); $st->execute([$_SESSION['user_id']]);
        $row = $st->fetch();
    }
    if ($row && $row['rol_id'] === null) {           // usuario sin rol: migrar y releer
        permMigrar($pdo);
        $st = $pdo->prepare($sql); $st->execute([$_SESSION['user_id']]);
        $row = $st->fetch();
    }
    if (!$row || !(int)$row['activo']) return null;

    $permisos = json_decode($row['permisos'] ?? '', true) ?: [];
    $cache = [
        'rol_id'     => (int)$row['rol_id'],
        'rol_nombre' => $row['rol_nombre'] ?? 'Sin rol',
        'es_admin'   => (bool)$row['es_admin'],
        'permisos'   => array_map('intval', $permisos),
    ];
    $_SESSION['user_rol_nombre'] = $cache['rol_nombre'];
    return $cache;
}

/** Nivel del usuario actual en un módulo (0, 1, 2) */
function permNivel(string $modulo): int {
    $u = permUsuarioActual();
    if (!$u) return PERM_NINGUNO;
    if ($u['es_admin']) return PERM_EDITAR;
    return (int)($u['permisos'][$modulo] ?? PERM_NINGUNO);
}

function puedeVer(string $modulo): bool    { return permNivel($modulo) >= PERM_VER; }
function puedeEditar(string $modulo): bool { return permNivel($modulo) >= PERM_EDITAR; }
function esAdminRol(): bool                { $u = permUsuarioActual(); return $u && $u['es_admin']; }

/** Módulo al que pertenece una página (sin .php), o null */
function permModuloDePagina(string $pagina): ?string {
    foreach (permModulos() as $clave => [, , $paginas]) {
        if (in_array($pagina, $paginas, true)) return $clave;
    }
    return null;
}

/** ¿Puede el usuario abrir esta página? (para el menú lateral) */
function puedeVerPagina(string $pagina): bool {
    if (in_array($pagina, permSoloAdmin(), true)) return esAdminRol();
    $m = permModuloDePagina($pagina);
    return $m === null || puedeVer($m);
}

/** Primera página a la que el usuario tiene acceso */
function permPaginaInicio(): ?string {
    foreach (permModulos() as $clave => [, , $paginas]) {
        if (puedeVer($clave)) return $paginas[0] . '.php';
    }
    return null;
}

/** ¿Tiene el nivel requerido en alguno de los módulos? null = libre */
function permAlguno(?array $modulos, int $nivel): bool {
    if ($modulos === null) return true;
    foreach ($modulos as $m) if (permNivel($m) >= $nivel) return true;
    return false;
}

function permScriptActual(): array {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? $_SERVER['PHP_SELF'] ?? '');
    $esApi  = (bool)preg_match('#/api/[^/]+\.php$#', $script);
    return [basename($script, '.php'), $esApi];
}

function permDenegarJson(string $msg): void {
    if (!headers_sent()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['success' => false, 'error' => $msg, 'permiso' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Valida la API actual. Se llama desde isAuthenticated(), una sola vez por request.
 */
function permValidarApi(): void {
    static $hecho = false;
    if ($hecho || PHP_SAPI === 'cli') return;
    $hecho = true;

    [$nombre, $esApi] = permScriptActual();
    if (!$esApi) return;

    if (in_array($nombre, permSoloAdmin(), true)) {
        if (!esAdminRol()) permDenegarJson('Solo un administrador puede hacer esto.');
        return;
    }
    $mapa = permApis();
    if (!isset($mapa[$nombre])) return;

    $metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    [$lectura, $escritura] = $mapa[$nombre];
    if (in_array($metodo, ['GET', 'HEAD', 'OPTIONS'], true)) {
        if (!permAlguno($lectura, PERM_VER)) permDenegarJson('No tienes acceso a este módulo.');
    } else {
        if (!permAlguno($escritura, PERM_EDITAR)) permDenegarJson('Tu rol solo permite ver este módulo, no modificarlo.');
    }
}

/**
 * Valida la página actual. Se llama desde requireAuth().
 */
function permValidarPagina(): void {
    if (PHP_SAPI === 'cli') return;
    [$nombre, $esApi] = permScriptActual();
    if ($esApi) { permValidarApi(); return; }

    $permitido = true;
    if (in_array($nombre, permSoloAdmin(), true)) {
        $permitido = esAdminRol();
    } elseif ($m = permModuloDePagina($nombre)) {
        $metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $permitido = $metodo === 'GET' ? puedeVer($m) : puedeEditar($m);
    }
    if ($permitido) return;

    $inicio = permPaginaInicio();
    if ($inicio && $inicio !== $nombre . '.php') {
        if (function_exists('setFlash')) setFlash('error', 'No tienes acceso a esa sección.');
        else $_SESSION['flash'] = ['type' => 'error', 'message' => 'No tienes acceso a esa sección.'];
        header('Location: ' . APP_URL . '/' . $inicio);
        exit;
    }
    http_response_code(403);
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Sin acceso</title></head>'
       . '<body style="font-family:Inter,system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;background:#F7F9FC;color:#0F172A">'
       . '<div style="text-align:center;max-width:380px;padding:24px"><h1 style="font-size:20px;margin:0 0 8px">Sin acceso</h1>'
       . '<p style="color:#475569;font-size:14px;margin:0 0 20px">Tu rol no tiene módulos habilitados. Pide a un administrador que te asigne permisos.</p>'
       . '<a href="' . APP_URL . '/logout.php" style="color:#2554EB;font-weight:600;font-size:14px">Cerrar sesión</a></div></body></html>';
    exit;
}

/** Nivel del usuario en el módulo de la página actual (para avisos de solo lectura) */
function permNivelPaginaActual(): ?int {
    [$nombre] = permScriptActual();
    $m = permModuloDePagina($nombre);
    return $m ? permNivel($m) : null;
}
