<?php
/** Controladores del sitio público. */

function site_render(string $view, array $data = []): void
{
    $data += ['title' => 'Primer Piso — Pisos, Decks y Revestimientos en Núñez, CABA', 'desc' => 'Pisos de madera, vinílicos, decks y revestimientos. Showroom de 300 m² en Núñez, CABA. Asesoramiento, colocación llave en mano y garantía de 10 años.', 'nav' => ''];
    $data['c'] = content();
    render('site/layout', 'site/' . $view, $data);
}

function site_home(): void
{
    site_render('home', ['nav' => 'home', 'ambiente' => true]);
}

function site_category(string $slug): void
{
    $cat = content()['categorias'][$slug] ?? null;
    if (!$cat) site_404();
    site_render('categoria', ['cat' => $cat, 'slug' => $slug, 'nav' => $slug, 'title' => $cat['seo_t'] . ' | Primer Piso', 'desc' => $cat['seo_d']]);
}

function site_obras(): void
{
    site_render('obras', ['nav' => 'obras', 'title' => 'Obras — Pisos, decks y escaleras | Primer Piso', 'desc' => 'Pisos, decks y escaleras en casas, departamentos y locales. Trabajos realizados por Primer Piso en CABA y GBA.']);
}

function site_nosotros(): void
{
    site_render('nosotros', ['nav' => 'nosotros', 'title' => 'Nosotros — Más de 20 años eligiendo pisos | Primer Piso', 'desc' => 'Más de 21 años asesorando en pisos y revestimientos. Showroom de 300 m² en Núñez y depósito de 600 m² en San Martín.']);
}

function site_showroom(): void
{
    site_render('showroom', ['nav' => 'showroom', 'title' => 'Showroom en Núñez — 300 m² en Av. Libertador | Primer Piso', 'desc' => 'Showroom de pisos de madera, vinílicos y decks en Av. del Libertador 6600, Núñez, CABA. A minutos de Vicente López y Belgrano.']);
}

function site_profesionales(): void
{
    site_render('profesionales', ['nav' => 'profesionales', 'title' => 'Profesionales — Arquitectos, estudios y constructoras | Primer Piso', 'desc' => 'Precios diferenciados, stock para obra, especificación y diseños a medida para arquitectos, diseñadores y constructores.']);
}

function site_faq(): void
{
    site_render('faq', ['nav' => 'faq', 'title' => 'Preguntas Frecuentes | Primer Piso', 'desc' => 'Cómo elegir el piso, instalación, humedad y losa radiante, mantenimiento, escaleras, tiempos de entrega, exteriores y revestimientos.']);
}

function site_contacto(): void
{
    $errors = [];
    $old = [];
    if (method() === 'POST') {
        $old = [
            'name' => input('nombre'), 'email' => input('email'), 'phone' => input('telefono'),
            'type' => input('sos', 'particular'), 'company' => input('empresa'),
            'interest' => input('interes'), 'message' => input('mensaje'),
        ];
        // Antispam: campo trampa y tiempo mínimo de carga
        $bot = input('sitio_web') !== '' || (time() - (int)input('_t', '0')) < 3;
        if ($old['name'] === '') $errors['nombre'] = 'Completá tu nombre.';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Revisá el email.';
        if ($old['message'] === '') $errors['mensaje'] = 'Contanos sobre tu proyecto.';
        if (!isset(CLIENT_TYPES[$old['type']])) $old['type'] = 'particular';

        if (!$errors && !$bot) {
            $utm = array_filter(['utm_source' => $_SESSION['utm']['utm_source'] ?? null, 'utm_campaign' => $_SESSION['utm']['utm_campaign'] ?? null, 'gclid' => $_SESSION['utm']['gclid'] ?? null]);
            $source = isset($utm['gclid']) ? 'google' : 'web';
            $cid = client_from_inquiry($old + ['source' => $source]);
            insert('inquiries', [
                'client_id' => $cid, 'channel' => 'web', 'interest' => mb_substr($old['interest'], 0, 120),
                'message' => mb_substr($old['message'], 0, 4000), 'page' => mb_substr((string)($_SERVER['HTTP_REFERER'] ?? ''), 0, 255),
                'utm' => $utm ? mb_substr(http_build_query($utm), 0, 255) : null, 'status' => 'nueva', 'created_at' => now(),
            ]);
            log_activity($cid, 'sistema', 'Consulta desde el sitio' . ($old['interest'] ? ' · ' . $old['interest'] : '') . "\n" . $old['message']);
            $_SESSION['gracias'] = ['nombre' => mb_substr(explode(' ', $old['name'])[0], 0, 40), 'nueva' => true];
            // Primero la página de gracias; el aviso por mail sale después, sin hacer esperar
            header('Location: ' . url('gracias'), true, 302);
            finish_response();
            $to = notify_email();
            if ($to) {
                $html = mail_layout('Nueva consulta desde el sitio',
                    '<p><b>' . e($old['name']) . '</b>' . ($old['company'] ? ' · ' . e($old['company']) : '') . '<br>'
                    . e($old['email']) . ($old['phone'] ? ' · ' . e($old['phone']) : '') . '<br>'
                    . e(CLIENT_TYPES[$old['type']]) . ($old['interest'] ? ' · ' . e($old['interest']) : '') . '</p>'
                    . '<p style="white-space:pre-line">' . e($old['message']) . '</p>'
                    . '<p><a href="' . e(rtrim((string)cfg('app_url'), '/') . '/crm/clientes/' . $cid) . '" style="color:#4e8a2f">Abrir la ficha en el CRM</a></p>');
                send_mail($to, 'Nueva consulta · ' . $old['name'], $html, $old['email']);
            }
            exit;
        }
        if ($bot) redirect('gracias');
    }
    site_render('contacto', ['nav' => 'contacto', 'errors' => $errors, 'old' => $old, 'title' => 'Contacto | Primer Piso', 'desc' => 'Contanos sobre tu proyecto. Av. del Libertador 6600, Núñez, CABA. WhatsApp +54 9 11 6541 9681.']);
}

/** Página de gracias. Con ?via=whatsapp el mensaje todavía lo tiene que enviar el visitante. */
function site_gracias(): void
{
    $via = ($_GET['via'] ?? '') === 'whatsapp' ? 'whatsapp' : 'web';
    $g = $via === 'web' ? ($_SESSION['gracias'] ?? []) : [];
    // La conversión se mide una sola vez: recargar la página no vuelve a contarla
    if ($g) $_SESSION['gracias']['nueva'] = false;
    site_render('gracias', ['nav' => 'gracias', 'via' => $via, 'nombre' => $g['nombre'] ?? '', 'nueva' => $g['nueva'] ?? false, 'noindex' => true, 'cotizador' => false, 'title' => 'Gracias por tu consulta | Primer Piso', 'desc' => 'Gracias por escribirle a Primer Piso.']);
}

/** Consulta rápida desde el cotizador o las muestras: queda en el CRM y el visitante sigue por WhatsApp o email. */
function site_consulta(): void
{
    header('Content-Type: application/json; charset=utf-8');
    if (method() !== 'POST') { http_response_code(405); echo '{"ok":false}'; exit; }
    $nombre = mb_substr(input('nombre'), 0, 120);
    $contacto = mb_substr(input('contacto'), 0, 120);
    if (input('sitio_web') !== '' || ($nombre === '' && $contacto === '')) { echo '{"ok":true}'; exit; }
    $email = filter_var($contacto, FILTER_VALIDATE_EMAIL) ? $contacto : '';
    $phone = $email === '' && preg_match('/\d{6,}/', preg_replace('/\D+/', '', $contacto)) ? $contacto : '';
    $canal = input('canal') === 'email' ? 'email' : 'whatsapp';
    // Por email la consulta termina acá: sin un dato de contacto no habría cómo responder
    if ($canal === 'email' && $email === '' && $phone === '') { http_response_code(422); echo '{"ok":false}'; exit; }
    $que = mb_substr(input('que'), 0, 60);
    $donde = mb_substr(input('donde'), 0, 60);
    $m2 = input('m2_no') ? 'a definir' : ((int)input('m2') ?: '') . ' m²';
    $muestras = array_slice(array_filter(array_map(fn($x) => mb_substr(trim((string)$x), 0, 120), (array)($_POST['muestras'] ?? []))), 0, 30);
    $msg = trim(implode("\n", array_filter([
        $que ? 'Quiere renovar: ' . $que : '', $donde ? 'Dónde: ' . $donde : '', $que || $donde ? 'Superficie: ' . $m2 : '',
        $muestras ? 'Muestras: ' . implode(', ', $muestras) : '', input('mensaje') ? 'Comentario: ' . mb_substr(input('mensaje'), 0, 1000) : '',
    ])));
    $utm = array_filter(['utm_source' => $_SESSION['utm']['utm_source'] ?? null, 'utm_campaign' => $_SESSION['utm']['utm_campaign'] ?? null, 'gclid' => $_SESSION['utm']['gclid'] ?? null]);
    $cid = client_from_inquiry([
        'name' => $nombre ?: ($phone ?: $email), 'email' => $email, 'phone' => $phone,
        'type' => input('pro') ? 'estudio' : 'particular', 'source' => isset($utm['gclid']) ? 'google' : 'web',
    ]);
    insert('inquiries', [
        'client_id' => $cid, 'channel' => $canal, 'interest' => mb_substr($que ?: ($muestras ? 'Muestras' : ''), 0, 120),
        'message' => $msg ?: 'Consulta rápida desde el sitio', 'page' => mb_substr((string)($_SERVER['HTTP_REFERER'] ?? ''), 0, 255),
        'utm' => $utm ? mb_substr(http_build_query($utm), 0, 255) : null, 'status' => 'nueva', 'created_at' => now(),
    ]);
    log_activity($cid, 'sistema', 'Consulta desde el cotizador del sitio (' . ($canal === 'email' ? 'espera respuesta' : 'sigue por WhatsApp') . ")\n" . $msg);
    if ($canal === 'email') $_SESSION['gracias'] = ['nombre' => mb_substr(explode(' ', $nombre)[0], 0, 40), 'nueva' => true];
    finish_response('{"ok":true}');
    if ($to = notify_email()) {
        $html = mail_layout($muestras && !$que ? 'Nuevo pedido de muestras' : 'Nueva consulta desde el cotizador',
            '<p><b>' . e($nombre ?: 'Sin nombre') . '</b>' . ($contacto ? '<br>' . e($contacto) : '') . (input('pro') ? '<br>Profesional' : '') . '</p>'
            . '<p style="white-space:pre-line">' . e($msg ?: 'Consulta rápida desde el sitio') . '</p>'
            . '<p>' . ($canal === 'email' ? 'Espera tu respuesta.' : 'Sigue por WhatsApp.') . '</p>'
            . '<p><a href="' . e(rtrim((string)cfg('app_url'), '/') . '/crm/clientes/' . $cid) . '" style="color:#4e8a2f">Abrir la ficha en el CRM</a></p>');
        send_mail($to, ($muestras && !$que ? 'Pedido de muestras · ' : 'Nueva consulta · ') . ($nombre ?: $contacto), $html, $email ?: null);
    }
    exit;
}

function site_robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo cfg('noindex') ? "User-agent: *\nDisallow: /\n" : "User-agent: *\nDisallow: /crm\nDisallow: /p/\nSitemap: " . rtrim((string)cfg('app_url', ''), '/') . "/sitemap.xml\n";
    exit;
}

function site_sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $base = rtrim((string)cfg('app_url', ''), '/');
    $urls = ['', 'categoria/pisos', 'categoria/exteriores', 'categoria/revestimientos', 'obras', 'nosotros', 'showroom', 'profesionales', 'preguntas-frecuentes', 'contacto'];
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as $u) echo '<url><loc>' . e($base . '/' . $u) . '</loc></url>';
    echo '</urlset>';
}

function site_404(): void
{
    http_response_code(404);
    site_render('404', ['title' => 'Página no encontrada | Primer Piso']);
    exit;
}

/** Guarda UTM / gclid de la primera visita para atribuir la consulta. */
function track_utm(): void
{
    foreach (['utm_source', 'utm_medium', 'utm_campaign', 'gclid', 'fbclid'] as $k) {
        if (!empty($_GET[$k]) && is_string($_GET[$k])) $_SESSION['utm'][$k] = mb_substr($_GET[$k], 0, 120);
    }
}
track_utm();

/* ---------- Presupuesto público ---------- */

function public_quote(string $token): void
{
    $q = row('SELECT * FROM quotes WHERE token = ?', [$token]);
    if (!$q || $q['status'] === 'borrador') site_404();
    $client = row('SELECT * FROM clients WHERE id = ?', [$q['client_id']]);
    $logged = user();

    if (method() === 'POST') {
        csrf_check();
        $act = input('accion');
        if ($act === 'aceptar' && in_array($q['status'], ['enviado', 'visto', 'negociacion'], true)) {
            $nombre = mb_substr(input('nombre'), 0, 120);
            update('quotes', (int)$q['id'], ['status' => 'aceptado', 'decided_at' => now(), 'decision_note' => 'Aceptado online por ' . $nombre, 'updated_at' => now()]);
            update('clients', (int)$client['id'], ['stage' => $client['stage'] === 'prospecto' ? 'activo' : $client['stage'], 'updated_at' => now()]);
            log_activity((int)$client['id'], 'sistema', 'Presupuesto ' . $q['number'] . ' aceptado online por ' . $nombre, (int)$q['id'], null, null);
            $to = notify_email();
            if ($to) send_mail($to, 'Presupuesto aceptado · ' . $q['number'], mail_layout('Presupuesto aceptado', '<p>' . e($client['name']) . ' aceptó el presupuesto <b>' . e($q['number']) . '</b> (' . e(money($q['total'], $q['currency'])) . ').</p><p>Firmó como: ' . e($nombre) . '</p>'));
            redirect('p/' . $token . '?ok=1');
        }
        redirect('p/' . $token);
    }

    if (!$logged && !$q['viewed_at']) {
        update('quotes', (int)$q['id'], ['viewed_at' => now(), 'status' => $q['status'] === 'enviado' ? 'visto' : $q['status']]);
        log_activity((int)$client['id'], 'sistema', 'El cliente abrió el presupuesto ' . $q['number'], (int)$q['id'], null, null);
    }
    $items = rows('SELECT * FROM quote_items WHERE quote_id = ? ORDER BY position, id', [$q['id']]);
    echo view('site/presupuesto', ['q' => $q, 'client' => $client, 'items' => $items, 'c' => content(), 'ok' => isset($_GET['ok'])]);
}

function public_quote_pdf(string $token): void
{
    $q = row('SELECT * FROM quotes WHERE token = ?', [$token]);
    if (!$q || $q['status'] === 'borrador') site_404();
    quote_pdf_send($q);
}
