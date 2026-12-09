<?php
/**
 * CRM - Logo configurable (archivo + tamaño)
 *
 * Se guarda en crm_configuraciones:
 *   logo_claro   → ruta del logo para fondos claros (menú lateral)
 *   logo_oscuro  → ruta del logo para fondos oscuros (pantalla de login)
 *   logo_alto_menu / logo_alto_login → alto en píxeles
 * Si no hay logo subido se usa el de la carpeta Assets/.
 */

const LOGO_DIR      = 'uploads/branding';
const LOGO_ALTO_MENU_DEF  = 28;
const LOGO_ALTO_LOGIN_DEF = 36;
const LOGO_ALTO_MENU_RANGO  = [16, 52];   // la cabecera del menú mide 60 px
const LOGO_ALTO_LOGIN_RANGO = [20, 120];

/** Logo por defecto de Assets/ ('claro' = versión negra, 'oscuro' = versión blanca) */
function logoPorDefecto(string $variante): string {
    $sufijo = $variante === 'oscuro' ? 'blanco' : 'negro';
    foreach (['logo_tangente_%s.png', 'logo_quantun_digital_%s.png'] as $patron) {
        $rel = 'Assets/' . sprintf($patron, $sufijo);
        if (is_file(BASE_PATH . '/' . $rel)) return $rel;
    }
    return '';
}

/** Valor de configuración: de $cfg si se pasa (lectura fresca), si no de crmConfig() */
function logoCfg(string $clave, ?array $cfg): string {
    return $cfg !== null ? (string)($cfg[$clave] ?? '') : crmConfig($clave);
}

/** Alto en px dentro del rango permitido */
function logoAlto(string $clave, int $def, array $rango, ?array $cfg = null): int {
    $v = (int)logoCfg($clave, $cfg);
    return max($rango[0], min($rango[1], $v ?: $def));
}

/**
 * Datos listos para pintar: ['src' => url relativa, 'alto' => px, 'personalizado' => bool]
 * $variante: 'claro' (fondo claro, menú) | 'oscuro' (fondo oscuro, login)
 */
function crmLogo(string $variante, ?array $cfg = null): array {
    $esOscuro = $variante === 'oscuro';
    $ruta = logoCfg($esOscuro ? 'logo_oscuro' : 'logo_claro', $cfg);
    $personalizado = false;
    if ($ruta !== '' && strpos($ruta, LOGO_DIR . '/') === 0 && is_file(BASE_PATH . '/' . $ruta)) {
        $personalizado = true;
        $src = $ruta . '?v=' . filemtime(BASE_PATH . '/' . $ruta);
    } else {
        $src = logoPorDefecto($variante);
    }
    return [
        'src'           => $src,
        'alto'          => $esOscuro
            ? logoAlto('logo_alto_login', LOGO_ALTO_LOGIN_DEF, LOGO_ALTO_LOGIN_RANGO, $cfg)
            : logoAlto('logo_alto_menu',  LOGO_ALTO_MENU_DEF,  LOGO_ALTO_MENU_RANGO, $cfg),
        'personalizado' => $personalizado,
    ];
}
