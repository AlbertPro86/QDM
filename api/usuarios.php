<?php
/**
 * CRM - API de Usuarios y Roles (solo administradores)
 *
 * GET    ?recurso=usuarios            → lista de usuarios
 * GET    ?recurso=roles               → roles + módulos disponibles
 * POST   ?recurso=usuarios            → crear usuario
 * PUT    ?recurso=usuarios            → editar usuario (password opcional)
 * DELETE ?recurso=usuarios&id=N       → eliminar usuario
 * POST   ?recurso=roles               → crear rol
 * PUT    ?recurso=roles               → editar rol
 * DELETE ?recurso=roles&id=N          → eliminar rol
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if (!isAuthenticated()) jsonResponse(['error' => 'No autorizado'], 401);
if (!esAdminRol())      jsonResponse(['error' => 'Solo un administrador puede gestionar usuarios y roles.'], 403);

$pdo = db();
permMigrar($pdo);

$method  = $_SERVER['REQUEST_METHOD'];
$recurso = $_GET['recurso'] ?? 'usuarios';
$in      = json_decode(file_get_contents('php://input'), true) ?: [];
$yo      = (int)$_SESSION['user_id'];

function rolPorId(PDO $pdo, int $id): ?array {
    $st = $pdo->prepare("SELECT * FROM crm_roles WHERE id = ?");
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function adminsActivos(PDO $pdo, int $excluirId = 0): int {
    $st = $pdo->prepare("SELECT COUNT(*) FROM usuarios u JOIN crm_roles r ON r.id = u.rol_id
                         WHERE u.activo = 1 AND r.es_admin = 1 AND u.id <> ?");
    $st->execute([$excluirId]);
    return (int)$st->fetchColumn();
}

function limpiarPermisos($p): array {
    $out = [];
    foreach (array_keys(permModulos()) as $m) {
        $n = (int)($p[$m] ?? 0);
        $out[$m] = max(PERM_NINGUNO, min(PERM_EDITAR, $n));
    }
    return $out;
}

try {
/* ═════════════════════════ ROLES ═════════════════════════ */
if ($recurso === 'roles') {
    switch ($method) {
    case 'GET':
        $roles = $pdo->query("SELECT r.*, (SELECT COUNT(*) FROM usuarios u WHERE u.rol_id = r.id) AS usuarios
                              FROM crm_roles r ORDER BY r.es_admin DESC, r.nombre")->fetchAll();
        foreach ($roles as &$r) {
            $r['permisos'] = limpiarPermisos(json_decode($r['permisos'] ?? '', true) ?: []);
            $r['es_admin'] = (int)$r['es_admin']; $r['sistema'] = (int)$r['sistema']; $r['usuarios'] = (int)$r['usuarios'];
        }
        $modulos = [];
        foreach (permModulos() as $k => [$label, $desc]) $modulos[] = ['clave' => $k, 'nombre' => $label, 'descripcion' => $desc];
        jsonResponse(['success' => true, 'data' => $roles, 'modulos' => $modulos]);

    case 'POST':
    case 'PUT':
        $nombre = trim($in['nombre'] ?? '');
        $desc   = trim($in['descripcion'] ?? '');
        if ($nombre === '' || mb_strlen($nombre) > 80) jsonResponse(['error' => 'El nombre del rol es obligatorio (máx. 80 caracteres).'], 422);
        $permisos = limpiarPermisos($in['permisos'] ?? []);

        if ($method === 'POST') {
            $st = $pdo->prepare("INSERT INTO crm_roles (nombre, descripcion, es_admin, sistema, permisos) VALUES (?,?,0,0,?)");
            $st->execute([$nombre, $desc ?: null, json_encode($permisos)]);
            $id = (int)$pdo->lastInsertId();
            logActivity($yo, 'crear', 'crm_roles', $id, "Rol creado: $nombre");
            jsonResponse(['success' => true, 'id' => $id]);
        }

        $id  = (int)($in['id'] ?? 0);
        $rol = rolPorId($pdo, $id);
        if (!$rol) jsonResponse(['error' => 'Rol no encontrado.'], 404);
        if ((int)$rol['es_admin']) {
            // El rol administrador siempre tiene acceso total: solo se edita nombre/descripción
            $pdo->prepare("UPDATE crm_roles SET nombre = ?, descripcion = ? WHERE id = ?")->execute([$nombre, $desc ?: null, $id]);
        } else {
            $pdo->prepare("UPDATE crm_roles SET nombre = ?, descripcion = ?, permisos = ? WHERE id = ?")
                ->execute([$nombre, $desc ?: null, json_encode($permisos), $id]);
        }
        logActivity($yo, 'editar', 'crm_roles', $id, "Rol editado: $nombre");
        jsonResponse(['success' => true]);

    case 'DELETE':
        $id  = (int)($_GET['id'] ?? 0);
        $rol = rolPorId($pdo, $id);
        if (!$rol) jsonResponse(['error' => 'Rol no encontrado.'], 404);
        if ((int)$rol['sistema'] || (int)$rol['es_admin']) jsonResponse(['error' => 'El rol Administrador no se puede eliminar.'], 422);
        $st = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE rol_id = ?"); $st->execute([$id]);
        if ((int)$st->fetchColumn() > 0) jsonResponse(['error' => 'Hay usuarios con este rol. Asígnales otro rol antes de eliminarlo.'], 422);
        $pdo->prepare("DELETE FROM crm_roles WHERE id = ?")->execute([$id]);
        logActivity($yo, 'eliminar', 'crm_roles', $id, "Rol eliminado: {$rol['nombre']}");
        jsonResponse(['success' => true]);
    }
    jsonResponse(['error' => 'Método no permitido'], 405);
}

/* ═════════════════════════ USUARIOS ═════════════════════════ */
switch ($method) {
case 'GET':
    $rows = $pdo->query("SELECT u.id, u.nombre, u.email, u.telefono, u.cargo, u.activo, u.rol_id, u.ultimo_login, u.created_at,
                                r.nombre AS rol_nombre, r.es_admin
                         FROM usuarios u LEFT JOIN crm_roles r ON r.id = u.rol_id
                         ORDER BY u.activo DESC, u.nombre")->fetchAll();
    foreach ($rows as &$r) {
        $r['activo'] = (int)$r['activo']; $r['es_admin'] = (int)$r['es_admin']; $r['es_yo'] = ((int)$r['id'] === $yo);
    }
    jsonResponse(['success' => true, 'data' => $rows]);

case 'POST':
case 'PUT':
    $esNuevo  = $method === 'POST';
    $id       = (int)($in['id'] ?? 0);
    $nombre   = trim($in['nombre'] ?? '');
    $email    = mb_strtolower(trim($in['email'] ?? ''));
    $telefono = trim($in['telefono'] ?? '');
    $cargo    = trim($in['cargo'] ?? '');
    $rolId    = (int)($in['rol_id'] ?? 0);
    $activo   = !empty($in['activo']) ? 1 : 0;
    $password = (string)($in['password'] ?? '');

    if ($nombre === '')                                 jsonResponse(['error' => 'El nombre es obligatorio.'], 422);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))     jsonResponse(['error' => 'El correo no es válido.'], 422);
    $rol = rolPorId($pdo, $rolId);
    if (!$rol)                                          jsonResponse(['error' => 'Selecciona un rol válido.'], 422);
    if ($esNuevo && $password === '')                   jsonResponse(['error' => 'La contraseña es obligatoria.'], 422);
    if ($password !== '' && mb_strlen($password) < 8)   jsonResponse(['error' => 'La contraseña debe tener al menos 8 caracteres.'], 422);

    $st = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE email = ? AND id <> ?");
    $st->execute([$email, $esNuevo ? 0 : $id]);
    if ((int)$st->fetchColumn() > 0) jsonResponse(['error' => 'Ya existe un usuario con ese correo.'], 422);

    $rolLegado = (int)$rol['es_admin'] ? 'admin' : 'agente';

    if ($esNuevo) {
        $st = $pdo->prepare("INSERT INTO usuarios (nombre, email, telefono, cargo, password, rol, rol_id, activo) VALUES (?,?,?,?,?,?,?,?)");
        $st->execute([$nombre, $email, $telefono ?: null, $cargo ?: null, password_hash($password, PASSWORD_DEFAULT), $rolLegado, $rolId, $activo]);
        $nid = (int)$pdo->lastInsertId();
        logActivity($yo, 'crear', 'usuarios', $nid, "Usuario creado: $email ({$rol['nombre']})");
        jsonResponse(['success' => true, 'id' => $nid]);
    }

    $st = $pdo->prepare("SELECT u.*, r.es_admin FROM usuarios u LEFT JOIN crm_roles r ON r.id = u.rol_id WHERE u.id = ?");
    $st->execute([$id]);
    $actual = $st->fetch();
    if (!$actual) jsonResponse(['error' => 'Usuario no encontrado.'], 404);

    if ($id === $yo) {
        if (!$activo)               jsonResponse(['error' => 'No puedes desactivar tu propio usuario.'], 422);
        if (!(int)$rol['es_admin']) jsonResponse(['error' => 'No puedes quitarte el rol de administrador a ti mismo.'], 422);
    }
    // Siempre debe quedar al menos un administrador activo
    if ((int)$actual['es_admin'] && (!(int)$rol['es_admin'] || !$activo) && adminsActivos($pdo, $id) === 0) {
        jsonResponse(['error' => 'Debe quedar al menos un administrador activo.'], 422);
    }

    $sql = "UPDATE usuarios SET nombre = ?, email = ?, telefono = ?, cargo = ?, rol = ?, rol_id = ?, activo = ?";
    $params = [$nombre, $email, $telefono ?: null, $cargo ?: null, $rolLegado, $rolId, $activo];
    if ($password !== '') { $sql .= ", password = ?"; $params[] = password_hash($password, PASSWORD_DEFAULT); }
    $sql .= " WHERE id = ?"; $params[] = $id;
    $pdo->prepare($sql)->execute($params);

    if ($id === $yo) { $_SESSION['user_nombre'] = $nombre; $_SESSION['user_email'] = $email; }
    logActivity($yo, 'editar', 'usuarios', $id, "Usuario editado: $email" . ($password !== '' ? ' (contraseña cambiada)' : ''));
    jsonResponse(['success' => true]);

case 'DELETE':
    $id = (int)($_GET['id'] ?? 0);
    if ($id === $yo) jsonResponse(['error' => 'No puedes eliminar tu propio usuario.'], 422);
    $st = $pdo->prepare("SELECT u.*, r.es_admin FROM usuarios u LEFT JOIN crm_roles r ON r.id = u.rol_id WHERE u.id = ?");
    $st->execute([$id]);
    $u = $st->fetch();
    if (!$u) jsonResponse(['error' => 'Usuario no encontrado.'], 404);
    if ((int)$u['es_admin'] && (int)$u['activo'] && adminsActivos($pdo, $id) === 0) {
        jsonResponse(['error' => 'Debe quedar al menos un administrador activo.'], 422);
    }
    // Si tiene historial (las notas de clientes se borrarían en cascada), solo se permite desactivar
    $historial = 0;
    foreach (["clientes_notas" => "usuario_id", "transacciones" => "registrado_por", "leads" => "asignado_a", "facturas" => "subido_por"] as $t => $col) {
        try {
            $st = $pdo->prepare("SELECT COUNT(*) FROM `$t` WHERE `$col` = ?"); $st->execute([$id]);
            $historial += (int)$st->fetchColumn();
        } catch (PDOException $e) { /* tabla inexistente */ }
    }
    if ($historial > 0) {
        jsonResponse(['error' => 'Este usuario tiene historial en el CRM (notas, transacciones o leads). Desactívalo en lugar de eliminarlo para no perder esa información.'], 422);
    }
    $pdo->prepare("DELETE FROM usuarios WHERE id = ?")->execute([$id]);
    logActivity($yo, 'eliminar', 'usuarios', $id, "Usuario eliminado: {$u['email']}");
    jsonResponse(['success' => true]);
}
jsonResponse(['error' => 'Método no permitido'], 405);

} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? 0) == 1062) jsonResponse(['error' => 'Ya existe un registro con ese nombre.'], 422);
    jsonResponse(['error' => APP_DEBUG ? $e->getMessage() : 'Error de base de datos.'], 500);
}
