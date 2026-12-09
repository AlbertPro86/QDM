<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireAuth();   // usuarios.php es solo para administradores (ver includes/permisos.php)
permMigrar(db());
$currentPage  = 'usuarios';
$pageTitle    = 'Usuarios y Roles';
$pageBreadcrumb = '<a href="dashboard.php" style="color:inherit;text-decoration:none;opacity:.65;transition:opacity .15s" onmouseenter="this.style.opacity=1" onmouseleave="this.style.opacity=.65">Dashboard</a>'
    . '<svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3" style="vertical-align:middle;margin:0 4px;opacity:.4"><path d="M9 5l7 7-7 7"/></svg>'
    . '<span style="font-weight:700;color:var(--color-text)">Usuarios y Roles</span>';
include __DIR__ . '/includes/header.php';
?>

<style>
.us-tabs{display:inline-flex;gap:2px;background:var(--color-surface-alt);border:1px solid var(--color-border);border-radius:8px;padding:3px}
.us-tab{border:0;background:transparent;padding:7px 14px;border-radius:6px;font:600 13px/1 inherit;font-family:inherit;color:var(--color-text-muted);cursor:pointer;display:inline-flex;align-items:center;gap:7px}
.us-tab.active{background:#fff;color:var(--color-text);box-shadow:var(--shadow-md)}
.us-tab .cnt{font-size:11px;font-family:var(--font-mono);color:var(--color-text-light)}
.us-panel{display:none}.us-panel.active{display:block}

.us-user{display:flex;align-items:center;gap:12px;min-width:0}
.us-avatar{width:34px;height:34px;border-radius:50%;background:var(--color-primary);color:#fff;display:grid;place-items:center;font-size:12px;font-weight:700;flex:none}
.us-avatar.off{background:var(--color-border);color:var(--color-text-muted)}
.us-name{font-weight:600;font-size:14px;color:var(--color-text);line-height:1.3}
.us-sub{font-size:12px;color:var(--color-text-light);line-height:1.3}
.us-you{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--q-lima-deep);background:var(--q-lima-soft);padding:2px 6px;border-radius:4px;margin-left:6px;vertical-align:middle}
.us-actions{display:flex;gap:4px;justify-content:flex-end}
.us-iconbtn{width:32px;height:32px;border:1px solid var(--color-border);background:#fff;border-radius:6px;display:grid;place-items:center;color:var(--color-text-muted);cursor:pointer;transition:all .12s}
.us-iconbtn:hover{color:var(--color-text);border-color:var(--color-text-light)}
.us-iconbtn.danger:hover{color:var(--color-danger);border-color:var(--color-danger)}
.us-iconbtn:disabled{opacity:.35;cursor:not-allowed}

.rol-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px}
.rol-card{background:#fff;border:1px solid var(--color-border);border-radius:10px;padding:18px;display:flex;flex-direction:column;gap:12px}
.rol-card-top{display:flex;justify-content:space-between;align-items:flex-start;gap:10px}
.rol-card-name{font-weight:700;font-size:15px;color:var(--color-text)}
.rol-card-desc{font-size:12.5px;color:var(--color-text-muted);margin-top:3px;line-height:1.45}
.rol-card-users{text-align:right;flex:none}
.rol-card-users b{display:block;font:700 18px/1 var(--font-mono);color:var(--color-text)}
.rol-card-users span{font-size:11px;color:var(--color-text-light)}
.rol-meter{display:flex;gap:3px;height:6px}
.rol-meter i{flex:1;border-radius:2px;background:var(--color-border-light)}
.rol-meter i.v{background:var(--color-info)}
.rol-meter i.e{background:var(--color-primary)}
.rol-legend{display:flex;gap:14px;font-size:11.5px;color:var(--color-text-muted)}
.rol-legend span{display:inline-flex;align-items:center;gap:5px}
.rol-legend i{width:8px;height:8px;border-radius:2px;display:inline-block}
.rol-card-foot{display:flex;gap:8px;margin-top:auto}

.perm-table{width:100%;border-collapse:collapse}
.perm-table th{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--color-text-light);text-align:left;padding:8px 10px;border-bottom:1px solid var(--color-border)}
.perm-table td{padding:9px 10px;border-bottom:1px solid var(--color-border-light);vertical-align:middle}
.perm-table tr:last-child td{border-bottom:0}
.perm-mod{font-weight:600;font-size:13.5px;color:var(--color-text);line-height:1.3}
.perm-desc{font-size:11.5px;color:var(--color-text-light);line-height:1.3}
.seg{display:inline-flex;border:1px solid var(--color-border);border-radius:7px;overflow:hidden;background:#fff}
.seg label{position:relative;cursor:pointer}
.seg input{position:absolute;opacity:0;pointer-events:none}
.seg span{display:block;padding:6px 11px;font-size:12px;font-weight:600;color:var(--color-text-muted);border-left:1px solid var(--color-border);white-space:nowrap;transition:background .12s,color .12s}
.seg label:first-child span{border-left:0}
.seg input:checked + span.n0{background:var(--color-surface-alt);color:var(--color-text)}
.seg input:checked + span.n1{background:var(--color-info-bg);color:var(--color-info)}
.seg input:checked + span.n2{background:var(--color-primary);color:#fff}
.seg input:focus-visible + span{outline:2px solid var(--color-info);outline-offset:-2px}
.perm-bulk{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--color-text-muted);margin-bottom:10px;flex-wrap:wrap}
.perm-bulk button{border:1px solid var(--color-border);background:#fff;border-radius:6px;padding:5px 10px;font:600 12px inherit;font-family:inherit;color:var(--color-text);cursor:pointer}
.perm-bulk button:hover{border-color:var(--color-text-light)}
.perm-admin-note{display:flex;gap:10px;align-items:flex-start;background:var(--color-info-bg);color:var(--color-info);border-radius:8px;padding:12px 14px;font-size:13px;line-height:1.45}

.pw-wrap-us{position:relative}
.pw-wrap-us .form-input{padding-right:42px}
.pw-eye{position:absolute;right:6px;top:50%;transform:translateY(-50%);width:32px;height:32px;border:0;background:transparent;color:var(--color-text-light);cursor:pointer;display:grid;place-items:center;border-radius:6px}
.pw-eye:hover{color:var(--color-text);background:var(--color-surface-alt)}
.us-switch{display:flex;align-items:center;gap:10px;cursor:pointer;font-size:13.5px;color:var(--color-text)}
.us-switch input{width:16px;height:16px;accent-color:var(--color-primary)}
.us-grid2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
@media(max-width:640px){.us-grid2{grid-template-columns:1fr}.perm-desc{display:none}.seg span{padding:6px 8px}}
</style>

<div class="page-header" style="margin-top:5px">
    <div class="page-header-left" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;flex:1">
        <div class="us-tabs" role="tablist">
            <button class="us-tab active" data-tab="usuarios" onclick="usTab('usuarios')" role="tab">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Usuarios <span class="cnt" id="cntUsuarios"></span>
            </button>
            <button class="us-tab" data-tab="roles" onclick="usTab('roles')" role="tab">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                Roles y accesos <span class="cnt" id="cntRoles"></span>
            </button>
        </div>
        <div style="position:relative" id="buscarWrap">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:var(--color-text-light);pointer-events:none"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/></svg>
            <input type="text" id="buscarUsuario" placeholder="Buscar usuario…" oninput="renderUsuarios()"
                style="width:220px;padding:8px 12px 8px 33px;border:1.5px solid var(--color-border);border-radius:var(--radius-sm);font-size:13px;background:#fff;color:var(--color-text);outline:none">
        </div>
    </div>
    <div class="page-header-right">
        <button class="btn btn-accent" id="btnNuevoUsuario" onclick="abrirUsuario()">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
            Nuevo usuario
        </button>
        <button class="btn btn-accent" id="btnNuevoRol" onclick="abrirRol()" style="display:none">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
            Nuevo rol
        </button>
    </div>
</div>

<!-- ─── Panel Usuarios ─── -->
<div class="us-panel active" id="panel-usuarios">
    <div class="card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Último acceso</th>
                        <th style="text-align:right">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tbUsuarios">
                    <tr><td colspan="5" style="text-align:center;padding:40px;color:var(--color-text-light)">Cargando…</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ─── Panel Roles ─── -->
<div class="us-panel" id="panel-roles">
    <div class="rol-grid" id="gridRoles"></div>
</div>

<!-- ─── Modal Usuario ─── -->
<div class="modal-overlay" id="modalUsuario">
    <div class="modal" style="max-width:560px">
        <div class="modal-header">
            <h3 class="modal-title" id="muTitulo">Nuevo usuario</h3>
            <button class="modal-close" onclick="cerrarModal('modalUsuario')" aria-label="Cerrar"><svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <form id="formUsuario" onsubmit="guardarUsuario(event)" autocomplete="off">
            <div class="modal-body" style="display:flex;flex-direction:column;gap:14px">
                <input type="hidden" id="muId">
                <div class="form-group" style="margin:0">
                    <label class="form-label" for="muNombre">Nombre completo *</label>
                    <input class="form-input" id="muNombre" required maxlength="100">
                </div>
                <div class="us-grid2">
                    <div class="form-group" style="margin:0">
                        <label class="form-label" for="muEmail">Correo (usuario de acceso) *</label>
                        <input class="form-input" id="muEmail" type="email" required maxlength="150" autocomplete="off">
                    </div>
                    <div class="form-group" style="margin:0">
                        <label class="form-label" for="muTelefono">Teléfono</label>
                        <input class="form-input" id="muTelefono" maxlength="30">
                    </div>
                </div>
                <div class="us-grid2">
                    <div class="form-group" style="margin:0">
                        <label class="form-label" for="muCargo">Cargo</label>
                        <input class="form-input" id="muCargo" maxlength="100" placeholder="Ej: Asesor comercial">
                    </div>
                    <div class="form-group" style="margin:0">
                        <label class="form-label" for="muRol">Rol *</label>
                        <select class="form-select form-input" id="muRol" required></select>
                    </div>
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label" for="muPassword" id="muPassLabel">Contraseña *</label>
                    <div class="pw-wrap-us">
                        <input class="form-input" id="muPassword" type="password" autocomplete="new-password" minlength="8">
                        <button type="button" class="pw-eye" onclick="togglePw('muPassword', this)" aria-label="Mostrar contraseña" title="Mostrar contraseña">
                            <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <div class="form-hint" id="muPassHint">Mínimo 8 caracteres.</div>
                </div>
                <label class="us-switch"><input type="checkbox" id="muActivo" checked> Usuario activo (puede iniciar sesión)</label>
                <div id="muRolResumen" style="font-size:12.5px;color:var(--color-text-muted);line-height:1.5"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="cerrarModal('modalUsuario')">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="muGuardar">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- ─── Modal Rol ─── -->
<div class="modal-overlay" id="modalRol">
    <div class="modal" style="max-width:720px">
        <div class="modal-header">
            <h3 class="modal-title" id="mrTitulo">Nuevo rol</h3>
            <button class="modal-close" onclick="cerrarModal('modalRol')" aria-label="Cerrar"><svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <form id="formRol" onsubmit="guardarRol(event)">
            <div class="modal-body modal-body-lg" style="display:flex;flex-direction:column;gap:14px">
                <input type="hidden" id="mrId">
                <div class="us-grid2">
                    <div class="form-group" style="margin:0">
                        <label class="form-label" for="mrNombre">Nombre del rol *</label>
                        <input class="form-input" id="mrNombre" required maxlength="80" placeholder="Ej: Contabilidad">
                    </div>
                    <div class="form-group" style="margin:0">
                        <label class="form-label" for="mrDesc">Descripción</label>
                        <input class="form-input" id="mrDesc" maxlength="255" placeholder="Para qué sirve este rol">
                    </div>
                </div>
                <div id="mrAdminNote" class="perm-admin-note" style="display:none">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" style="flex:none;margin-top:1px"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div>El rol Administrador tiene acceso total a todos los módulos y es el único que gestiona usuarios y roles. Solo puedes cambiar su nombre y descripción.</div>
                </div>
                <div id="mrPermisosWrap">
                    <div class="perm-bulk">
                        <span>Aplicar a todos:</span>
                        <button type="button" onclick="permTodos(0)">Sin acceso</button>
                        <button type="button" onclick="permTodos(1)">Ver</button>
                        <button type="button" onclick="permTodos(2)">Editar</button>
                    </div>
                    <div style="border:1px solid var(--color-border);border-radius:8px;overflow:hidden">
                        <table class="perm-table">
                            <thead><tr><th>Módulo</th><th style="text-align:right">Acceso</th></tr></thead>
                            <tbody id="tbPermisos"></tbody>
                        </table>
                    </div>
                    <div class="form-hint" style="margin-top:8px"><b>Ver</b>: puede abrir el módulo y consultar. <b>Editar</b>: además puede crear, modificar y eliminar.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="cerrarModal('modalRol')">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="mrGuardar">Guardar rol</button>
            </div>
        </form>
    </div>
</div>

<script>
const API_US = 'api/usuarios.php';
let US = [], ROLES = [], MODULOS = [];
const NIVEL_TXT = ['Sin acceso', 'Ver', 'Editar'];

function esc(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
function iniciales(n) { return String(n || '').trim().split(/\s+/).slice(0, 2).map(p => p[0] || '').join('').toUpperCase() || 'U'; }
function fechaRel(f) {
    if (!f) return '<span style="color:var(--color-text-light)">Nunca</span>';
    const d = new Date(f.replace(' ', 'T')), s = (Date.now() - d) / 1000;
    let rel = s < 60 ? 'hace un momento' : s < 3600 ? `hace ${Math.floor(s/60)} min` : s < 86400 ? `hace ${Math.floor(s/3600)} h` : `hace ${Math.floor(s/86400)} d`;
    return `<div style="font-size:13px;color:var(--color-text)">${rel}</div><div class="us-sub">${d.toLocaleDateString('es-CO', {day:'2-digit', month:'short', year:'numeric'})}</div>`;
}

async function api(url, opts = {}) {
    const r = await fetch(url, { headers: { 'Content-Type': 'application/json' }, ...opts });
    const j = await r.json().catch(() => ({}));
    if (!r.ok || j.success === false) throw new Error(j.error || 'Error inesperado');
    return j;
}

function usTab(t) {
    document.querySelectorAll('.us-tab').forEach(b => b.classList.toggle('active', b.dataset.tab === t));
    document.querySelectorAll('.us-panel').forEach(p => p.classList.toggle('active', p.id === 'panel-' + t));
    document.getElementById('btnNuevoUsuario').style.display = t === 'usuarios' ? '' : 'none';
    document.getElementById('btnNuevoRol').style.display     = t === 'roles' ? '' : 'none';
    document.getElementById('buscarWrap').style.display      = t === 'usuarios' ? '' : 'none';
    history.replaceState(null, '', '#' + t);
}

async function cargar() {
    try {
        const [u, r] = await Promise.all([api(API_US + '?recurso=usuarios'), api(API_US + '?recurso=roles')]);
        US = u.data; ROLES = r.data; MODULOS = r.modulos;
        renderUsuarios(); renderRoles();
    } catch (e) { showToast(e.message, 'error'); }
}

/* ─── Usuarios ─── */
function renderUsuarios() {
    const q = (document.getElementById('buscarUsuario').value || '').toLowerCase().trim();
    const lista = US.filter(u => !q || [u.nombre, u.email, u.rol_nombre, u.cargo].some(v => (v || '').toLowerCase().includes(q)));
    document.getElementById('cntUsuarios').textContent = US.length;
    const tb = document.getElementById('tbUsuarios');
    if (!lista.length) {
        tb.innerHTML = `<tr><td colspan="5"><div class="empty-state" style="padding:40px"><div class="empty-state-title">Sin resultados</div><div class="empty-state-text">No hay usuarios que coincidan con la búsqueda.</div></div></td></tr>`;
        return;
    }
    tb.innerHTML = lista.map(u => `
        <tr>
            <td>
                <div class="us-user">
                    <div class="us-avatar ${u.activo ? '' : 'off'}">${esc(iniciales(u.nombre))}</div>
                    <div style="min-width:0">
                        <div class="us-name">${esc(u.nombre)}${u.es_yo ? '<span class="us-you">Tú</span>' : ''}</div>
                        <div class="us-sub">${esc(u.email)}</div>
                        ${u.cargo ? `<div class="us-sub">${esc(u.cargo)}</div>` : ''}
                    </div>
                </div>
            </td>
            <td><span class="badge ${u.es_admin ? 'badge-primary' : 'badge-info'}">${esc(u.rol_nombre || 'Sin rol')}</span></td>
            <td><span class="badge ${u.activo ? 'badge-success' : 'badge-default'}">${u.activo ? 'Activo' : 'Inactivo'}</span></td>
            <td>${fechaRel(u.ultimo_login)}</td>
            <td>
                <div class="us-actions">
                    <button class="us-iconbtn" title="Editar" aria-label="Editar" onclick="abrirUsuario(${u.id})">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    <button class="us-iconbtn" title="${u.activo ? 'Desactivar' : 'Activar'}" aria-label="${u.activo ? 'Desactivar' : 'Activar'}" onclick="toggleActivo(${u.id})" ${u.es_yo ? 'disabled' : ''}>
                        ${u.activo
                            ? '<svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>'
                            : '<svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>'}
                    </button>
                    <button class="us-iconbtn danger" title="Eliminar" aria-label="Eliminar" onclick="eliminarUsuario(${u.id})" ${u.es_yo ? 'disabled' : ''}>
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
            </td>
        </tr>`).join('');
}

function resumenRol(rolId) {
    const r = ROLES.find(x => x.id == rolId);
    const box = document.getElementById('muRolResumen');
    if (!r) { box.innerHTML = ''; return; }
    if (r.es_admin) { box.innerHTML = '<b>Acceso total</b> a todos los módulos, incluida la gestión de usuarios y roles.'; return; }
    const ed = MODULOS.filter(m => r.permisos[m.clave] === 2).map(m => m.nombre);
    const ve = MODULOS.filter(m => r.permisos[m.clave] === 1).map(m => m.nombre);
    box.innerHTML = (ed.length ? `<div><b>Edita:</b> ${esc(ed.join(', '))}</div>` : '')
                  + (ve.length ? `<div><b>Solo ve:</b> ${esc(ve.join(', '))}</div>` : '')
                  + (!ed.length && !ve.length ? '<div>Este rol no tiene módulos habilitados.</div>' : '');
}

function abrirUsuario(id = null) {
    const u = id ? US.find(x => x.id == id) : null;
    document.getElementById('formUsuario').reset();
    document.getElementById('muTitulo').textContent = u ? 'Editar usuario' : 'Nuevo usuario';
    document.getElementById('muId').value       = u ? u.id : '';
    document.getElementById('muNombre').value   = u ? u.nombre : '';
    document.getElementById('muEmail').value    = u ? u.email : '';
    document.getElementById('muTelefono').value = u ? (u.telefono || '') : '';
    document.getElementById('muCargo').value    = u ? (u.cargo || '') : '';
    document.getElementById('muActivo').checked = u ? !!u.activo : true;
    document.getElementById('muActivo').disabled = !!(u && u.es_yo);
    const sel = document.getElementById('muRol');
    sel.innerHTML = ROLES.map(r => `<option value="${r.id}">${esc(r.nombre)}</option>`).join('');
    const def = ROLES.find(r => !r.es_admin) || ROLES[0];
    sel.value = u ? u.rol_id : (def ? def.id : '');
    sel.onchange = () => resumenRol(sel.value);
    resumenRol(sel.value);
    const pw = document.getElementById('muPassword');
    pw.type = 'password'; pw.required = !u;
    document.getElementById('muPassLabel').textContent = u ? 'Nueva contraseña' : 'Contraseña *';
    document.getElementById('muPassHint').textContent  = u ? 'Déjala vacía para no cambiarla. Mínimo 8 caracteres.' : 'Mínimo 8 caracteres.';
    document.getElementById('modalUsuario').classList.add('show');
    setTimeout(() => document.getElementById('muNombre').focus(), 60);
}

async function guardarUsuario(e) {
    e.preventDefault();
    const id = document.getElementById('muId').value;
    const body = {
        id: id ? +id : undefined,
        nombre:   document.getElementById('muNombre').value.trim(),
        email:    document.getElementById('muEmail').value.trim(),
        telefono: document.getElementById('muTelefono').value.trim(),
        cargo:    document.getElementById('muCargo').value.trim(),
        rol_id:   +document.getElementById('muRol').value,
        activo:   document.getElementById('muActivo').checked,
        password: document.getElementById('muPassword').value,
    };
    const btn = document.getElementById('muGuardar'); btn.disabled = true;
    try {
        await api(API_US + '?recurso=usuarios', { method: id ? 'PUT' : 'POST', body: JSON.stringify(body) });
        showToast(id ? 'Usuario actualizado' : 'Usuario creado', 'success');
        cerrarModal('modalUsuario');
        await cargar();
    } catch (err) { showToast(err.message, 'error'); }
    finally { btn.disabled = false; }
}

async function toggleActivo(id) {
    const u = US.find(x => x.id == id); if (!u) return;
    if (u.activo && !await confirmAction(`${u.nombre} no podrá iniciar sesión hasta que lo vuelvas a activar.`, { title: '¿Desactivar usuario?', okText: 'Desactivar' })) return;
    try {
        await api(API_US + '?recurso=usuarios', { method: 'PUT', body: JSON.stringify({ ...u, activo: !u.activo, password: '' }) });
        showToast(u.activo ? 'Usuario desactivado' : 'Usuario activado', 'success');
        await cargar();
    } catch (err) { showToast(err.message, 'error'); }
}

async function eliminarUsuario(id) {
    const u = US.find(x => x.id == id); if (!u) return;
    if (!await confirmAction(`Se eliminará ${u.nombre} (${u.email}). Esta acción no se puede deshacer.`, { title: '¿Eliminar usuario?' })) return;
    try {
        await api(API_US + '?recurso=usuarios&id=' + id, { method: 'DELETE' });
        showToast('Usuario eliminado', 'success');
        await cargar();
    } catch (err) { showToast(err.message, 'error', 6000); }
}

/* ─── Roles ─── */
function renderRoles() {
    document.getElementById('cntRoles').textContent = ROLES.length;
    document.getElementById('gridRoles').innerHTML = ROLES.map(r => {
        const niveles = MODULOS.map(m => r.es_admin ? 2 : (r.permisos[m.clave] || 0));
        const nE = niveles.filter(n => n === 2).length, nV = niveles.filter(n => n === 1).length;
        return `
        <div class="rol-card">
            <div class="rol-card-top">
                <div style="min-width:0">
                    <div class="rol-card-name">${esc(r.nombre)}</div>
                    <div class="rol-card-desc">${esc(r.descripcion || 'Sin descripción')}</div>
                </div>
                <div class="rol-card-users"><b>${r.usuarios}</b><span>${r.usuarios === 1 ? 'usuario' : 'usuarios'}</span></div>
            </div>
            <div class="rol-meter" title="${nE} editar · ${nV} ver · ${MODULOS.length - nE - nV} sin acceso">
                ${niveles.map(n => `<i class="${n === 2 ? 'e' : n === 1 ? 'v' : ''}"></i>`).join('')}
            </div>
            <div class="rol-legend">
                <span><i style="background:var(--color-primary)"></i>Edita ${nE}</span>
                <span><i style="background:var(--color-info)"></i>Ve ${nV}</span>
                <span><i style="background:var(--color-border-light)"></i>Sin acceso ${MODULOS.length - nE - nV}</span>
            </div>
            <div class="rol-card-foot">
                <button class="btn btn-outline btn-sm" onclick="abrirRol(${r.id})">${r.es_admin ? 'Ver accesos' : 'Editar accesos'}</button>
                ${r.es_admin ? '' : `<button class="btn btn-ghost btn-sm" onclick="eliminarRol(${r.id})" style="color:var(--color-danger)">Eliminar</button>`}
            </div>
        </div>`;
    }).join('');
}

function abrirRol(id = null) {
    const r = id ? ROLES.find(x => x.id == id) : null;
    document.getElementById('formRol').reset();
    document.getElementById('mrTitulo').textContent = r ? 'Editar rol' : 'Nuevo rol';
    document.getElementById('mrId').value     = r ? r.id : '';
    document.getElementById('mrNombre').value = r ? r.nombre : '';
    document.getElementById('mrDesc').value   = r ? (r.descripcion || '') : '';
    const esAdm = !!(r && r.es_admin);
    document.getElementById('mrAdminNote').style.display    = esAdm ? 'flex' : 'none';
    document.getElementById('mrPermisosWrap').style.display = esAdm ? 'none' : '';
    document.getElementById('tbPermisos').innerHTML = MODULOS.map(m => {
        const n = r ? (r.permisos[m.clave] || 0) : 0;
        return `<tr>
            <td><div class="perm-mod">${esc(m.nombre)}</div><div class="perm-desc">${esc(m.descripcion)}</div></td>
            <td style="text-align:right">
                <div class="seg" role="radiogroup" aria-label="Acceso a ${esc(m.nombre)}">
                    ${[0, 1, 2].map(v => `<label><input type="radio" name="p_${m.clave}" value="${v}" ${n === v ? 'checked' : ''}><span class="n${v}">${NIVEL_TXT[v]}</span></label>`).join('')}
                </div>
            </td>
        </tr>`;
    }).join('');
    document.getElementById('modalRol').classList.add('show');
    setTimeout(() => document.getElementById('mrNombre').focus(), 60);
}

function permTodos(v) {
    document.querySelectorAll(`#tbPermisos input[value="${v}"]`).forEach(i => i.checked = true);
}

async function guardarRol(e) {
    e.preventDefault();
    const id = document.getElementById('mrId').value;
    const permisos = {};
    MODULOS.forEach(m => { const c = document.querySelector(`#tbPermisos input[name="p_${m.clave}"]:checked`); permisos[m.clave] = c ? +c.value : 0; });
    const body = { id: id ? +id : undefined, nombre: document.getElementById('mrNombre').value.trim(), descripcion: document.getElementById('mrDesc').value.trim(), permisos };
    const btn = document.getElementById('mrGuardar'); btn.disabled = true;
    try {
        await api(API_US + '?recurso=roles', { method: id ? 'PUT' : 'POST', body: JSON.stringify(body) });
        showToast(id ? 'Rol actualizado' : 'Rol creado', 'success');
        cerrarModal('modalRol');
        await cargar();
    } catch (err) { showToast(err.message, 'error'); }
    finally { btn.disabled = false; }
}

async function eliminarRol(id) {
    const r = ROLES.find(x => x.id == id); if (!r) return;
    if (!await confirmAction(`Se eliminará el rol "${r.nombre}". Esta acción no se puede deshacer.`, { title: '¿Eliminar rol?' })) return;
    try {
        await api(API_US + '?recurso=roles&id=' + id, { method: 'DELETE' });
        showToast('Rol eliminado', 'success');
        await cargar();
    } catch (err) { showToast(err.message, 'error', 6000); }
}

/* ─── Utilidades ─── */
function cerrarModal(id) { document.getElementById(id).classList.remove('show'); }
function togglePw(inputId, btn) {
    const i = document.getElementById(inputId), show = i.type === 'password';
    i.type = show ? 'text' : 'password';
    btn.title = btn.ariaLabel = show ? 'Ocultar contraseña' : 'Mostrar contraseña';
    btn.style.color = show ? 'var(--color-text)' : '';
}
['modalUsuario', 'modalRol'].forEach(id => document.getElementById(id).addEventListener('click', function (e) { if (e.target === this) cerrarModal(id); }));
document.addEventListener('keydown', e => { if (e.key === 'Escape') ['modalUsuario', 'modalRol'].forEach(cerrarModal); });

if (location.hash === '#roles') usTab('roles');
cargar();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
