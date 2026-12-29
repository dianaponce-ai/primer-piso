<?php

/** Escapa texto para HTML. */
function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Ruta base donde vive el sitio ('' en la raíz del dominio). */
function base_path(): string
{
    return rtrim((string)cfg('base_path', ''), '/');
}

/** URL interna. En modo exportación estática genera archivos .html planos. */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    if (defined('STATIC_EXPORT')) {
        [$p, $hash] = array_pad(explode('#', $path, 2), 2, null);
        $p = $p === '' ? 'index' : str_replace('/', '-', trim($p, '/'));
        return $p . '.html' . ($hash ? '#' . $hash : '');
    }
    return base_path() . '/' . $path;
}

function asset(string $path): string
{
    $file = ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr((string)filemtime($file), -6) : '1';
    if (defined('STATIC_EXPORT')) return 'assets/' . ltrim($path, '/');
    return base_path() . '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

/**
 * Imagen del catálogo. Si ya se importó a /assets/media se sirve local;
 * si no, se usa el archivo original en Framer.
 */
function media(string $file, int $w = 1200): string
{
    if ($file === '') return '';
    if (is_file(ROOT . '/assets/media/' . $file)) {
        return defined('STATIC_EXPORT') ? 'assets/media/' . $file : base_path() . '/assets/media/' . $file;
    }
    $isVideo = str_ends_with($file, '.mp4');
    return 'https://framerusercontent.com/' . ($isVideo ? 'assets/' : 'images/') . $file . ($isVideo ? '' : '?width=' . $w);
}

function wa_link(?string $msg = null, ?string $phone = null): string
{
    $phone = preg_replace('/\D+/', '', $phone ?? content()['empresa']['whatsapp']);
    $msg = $msg ?? content()['wa_msg'];
    return 'https://wa.me/' . $phone . '?text=' . rawurlencode($msg);
}

function redirect(string $to): never
{
    header('Location: ' . (str_starts_with($to, 'http') ? $to : url($to)));
    exit;
}

/**
 * Entrega la respuesta al visitante y deja seguir el script (por ejemplo, para mandar un mail).
 * Cierra la sesión: mientras está abierta, la página siguiente del mismo visitante queda esperando.
 */
function finish_response(string $body = ''): void
{
    session_write_close();
    ignore_user_abort(true);
    $fin = function_exists('fastcgi_finish_request') ? 'fastcgi_finish_request' : (function_exists('litespeed_finish_request') ? 'litespeed_finish_request' : null);
    if (!$fin) {
        header('Content-Length: ' . strlen($body));
        header('Connection: close');
    }
    echo $body;
    if ($fin) { $fin(); return; }
    while (ob_get_level()) ob_end_flush();
    flush();
}

function method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function input(string $k, $default = '')
{
    $v = $_POST[$k] ?? $_GET[$k] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function flash(?string $msg = null, string $type = 'ok')
{
    if ($msg !== null) {
        $_SESSION['flash'] = [$msg, $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        exit('La sesión expiró. Volvé atrás y recargá la página.');
    }
}

function view(string $name, array $data = []): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP . '/views/' . $name . '.php';
    return (string)ob_get_clean();
}

function render(string $layout, string $name, array $data = []): void
{
    $data['_content'] = view($name, $data);
    echo view($layout, $data);
}

function money($n, string $cur = 'ARS'): string
{
    $sym = $cur === 'USD' ? 'US$ ' : '$ ';
    return $sym . number_format((float)$n, 2, ',', '.');
}

function num($n, int $dec = 2): string
{
    $s = number_format((float)$n, $dec, ',', '.');
    return $dec > 0 ? rtrim(rtrim($s, '0'), ',') : $s;
}

function parse_num($v): float
{
    $v = trim((string)$v);
    if ($v === '') return 0.0;
    // Acepta 1.234,56 y 1234.56
    if (str_contains($v, ',')) $v = str_replace(['.', ','], ['', '.'], $v);
    return (float)preg_replace('/[^0-9.\-]/', '', $v);
}

function fecha(?string $d, bool $hora = false): string
{
    if (!$d) return '—';
    $t = strtotime($d);
    if (!$t) return '—';
    $m = ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'][(int)date('n', $t) - 1];
    return date('j', $t) . ' ' . $m . ' ' . date('Y', $t) . ($hora ? ' · ' . date('H:i', $t) : '');
}

function hace(?string $d): string
{
    if (!$d) return '';
    $s = time() - strtotime($d);
    if ($s < 60) return 'recién';
    if ($s < 3600) return 'hace ' . floor($s / 60) . ' min';
    if ($s < 86400) return 'hace ' . floor($s / 3600) . ' h';
    if ($s < 86400 * 30) return 'hace ' . floor($s / 86400) . ' d';
    return fecha($d);
}

function iniciales(string $n): string
{
    $p = preg_split('/\s+/', trim($n)) ?: [''];
    return mb_strtoupper(mb_substr($p[0], 0, 1) . (isset($p[1]) ? mb_substr($p[1], 0, 1) : ''));
}

function slug(string $s): string
{
    $s = iconv('UTF-8', 'ASCII//TRANSLIT', $s) ?: $s;
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-');
}

/** Catálogo compacto para el navegador: líneas con sus opciones (muestras, ficha y ambiente). */
function catalog_json(): array
{
    static $out = null;
    if ($out !== null) return $out;
    $out = [];
    foreach (content()['categorias'] as $cs => $cat) {
        foreach ($cat['lineas'] as $l) {
            if (empty($l['items'])) continue;
            $items = [];
            foreach ($l['items'] as [$n, $img]) {
                $items[] = ['id' => $l['id'] . '-' . slug($n), 'n' => $n, 't' => media($img, 500), 'g' => media($img, 1400)];
            }
            $out[$l['id']] = ['n' => $l['n'], 'cat' => $cs, 'catn' => $cat['nombre'], 'd' => $l['d'], 'url' => url('categoria/' . $cs . '#' . $l['id']), 'items' => $items];
        }
    }
    return $out;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

/** Ícono SVG de línea fina. */
function icon(string $n, int $s = 18): string
{
    $p = [
        'wa'     => '<path d="M20 11.6a8.3 8.3 0 0 1-12.3 7.3L4 20l1.1-3.6A8.3 8.3 0 1 1 20 11.6Z"/><path d="M9 8.5c0 3.2 2.6 6.5 6 6.5l1.2-1.4-1.8-1-1 .7c-1-.4-2-1.4-2.4-2.4l.7-1-1-1.8L9.3 8.3"/>',
        'play'   => '<path d="M8 5.5v13l10.5-6.5z" fill="currentColor"/>',
        'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>',
        'home'   => '<path d="M4 11 12 4l8 7v9H4z"/><path d="M10 20v-5h4v5"/>',
        'users'  => '<circle cx="9" cy="8" r="3.5"/><path d="M3 20c.5-3.5 3-5.5 6-5.5s5.5 2 6 5.5"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.8c1.7.7 2.8 2.4 3 5.2"/>',
        'doc'    => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
        'cal'    => '<rect x="4" y="5" width="16" height="15"/><path d="M4 10h16M9 3v4M15 3v4"/>',
        'box'    => '<path d="M4 7.5 12 4l8 3.5v9L12 20l-8-3.5z"/><path d="M4 7.5 12 11l8-3.5M12 11v9"/>',
        'chart'  => '<path d="M4 20V10M10 20V4M16 20v-7M21 20H3"/>',
        'gear'   => '<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M5.6 18.4l2.1-2.1M16.3 7.7l2.1-2.1"/>',
        'out'    => '<path d="M14 4h6v16h-6M10 8l-4 4 4 4M6 12h10"/>',
        'mail'   => '<rect x="3" y="5" width="18" height="14"/><path d="m3 6 9 7 9-7"/>',
        'phone'  => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a1 1 0 0 1-1 1A16 16 0 0 1 4 5a1 1 0 0 1 1-1"/>',
        'pin'    => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'clock'  => '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>',
        'check'  => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'edit'   => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13 7 4 4"/>',
        'copy'   => '<rect x="8" y="8" width="12" height="12"/><path d="M16 8V4H4v12h4"/>',
        'send'   => '<path d="M21 3 3 10.5l7 3 3 7z"/><path d="m10 13.5 4-4"/>',
        'print'  => '<path d="M7 9V3h10v6M7 17H4v-8h16v8h-3"/><path d="M7 14h10v7H7z"/>',
        'note'   => '<path d="M5 4h14v12l-4 4H5z"/><path d="M15 20v-4h4M9 9h6M9 13h4"/>',
        'x'      => '<path d="M6 6l12 12M18 6 6 18"/>',
        'trash'  => '<path d="M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13"/>',
        'eye'    => '<path d="M2.5 12c2.2-4 5.5-6.5 9.5-6.5s7.3 2.5 9.5 6.5c-2.2 4-5.5 6.5-9.5 6.5S4.7 16 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/>',
        'ig'     => '<rect x="4" y="4" width="16" height="16" rx="4.5"/><circle cx="12" cy="12" r="3.6"/><circle cx="17" cy="7" r=".6"/>',
        'menu'   => '<path d="M4 8h16M4 16h16"/>',
        'link'   => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'up'     => '<path d="M6 15l6-6 6 6"/>',
        'sun'    => '<circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6 7 7M17 17l1.4 1.4M18.4 5.6 17 7M7 17l-1.4 1.4"/>',
        'stack'  => '<path d="M4 8.5 14 4l6 2.5-10 4.5zM4 8.5V13l6 2.5V11M20 6.5V11l-10 4.5"/>',
        'grid'   => '<path d="M4 4h16v16H4zM9.3 4v16M14.7 4v16M4 11h5.3M9.3 15h5.4M14.7 9H20"/>',
        'room'   => '<path d="M4 11 12 4l8 7v9h-5v-6H9v6H4z"/>',
    ][$n] ?? '';
    return '<svg class="i" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Correo que recibe las consultas del sitio y las aceptaciones de presupuestos. */
function notify_email(): string
{
    return (string)(setting('notify_email') ?: cfg('mail.notify', 'info@primerpisoflooring.com.ar'));
}

/** Los códigos de medición se cargan si están activados; en un sitio de prueba (noindex) arrancan apagados. */
function tracking_on(): bool
{
    $v = setting('tracking_on');
    return $v === null ? !cfg('noindex') : $v === '1';
}

function tracking_ids(): array
{
    return [
        'gtm' => trim((string)(setting('gtm_id') ?? cfg('tracking.gtm_id', ''))),
        'ga4' => trim((string)(setting('ga4_id') ?? cfg('tracking.ga4_id', ''))),
        'pixel' => trim((string)(setting('meta_pixel_id') ?? cfg('tracking.meta_pixel_id', ''))),
    ];
}
