<?php
/**
 * Primer Piso — sitio público + CRM.
 * Todo pasa por este archivo (ver .htaccess).
 */
// Servidor de desarrollo de PHP: servir archivos existentes directo
if (PHP_SAPI === 'cli-server') {
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($f)) {
        if (str_ends_with($f, '.php')) { require $f; return true; }
        return false;
    }
}

require __DIR__ . '/app/bootstrap.php';
session_boot();

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$bp = base_path();
if ($bp && str_starts_with($path, $bp)) $path = substr($path, strlen($bp));
$path = trim(rawurldecode($path), '/');

require APP . '/site.php';
require APP . '/crm_routes.php';

if (preg_match('#^(crm|p)(/|$)#', $path)) moneda_schema();

$routes = [
    ''                       => 'site_home',
    'categoria/([a-z-]+)'    => 'site_category',
    'obras'                  => 'site_obras',
    'nosotros'               => 'site_nosotros',
    'showroom'               => 'site_showroom',
    'profesionales'          => 'site_profesionales',
    'preguntas-frecuentes'   => 'site_faq',
    'contacto'               => 'site_contacto',
    'consulta'               => 'site_consulta',
    'gracias'                => 'site_gracias',
    'sitemap\.xml'           => 'site_sitemap',
    'robots\.txt'            => 'site_robots',
    'p/([A-Za-z0-9_-]{16,40})' => 'public_quote',
    'p/([A-Za-z0-9_-]{16,40})/pdf' => 'public_quote_pdf',

    'crm'                    => 'crm_dashboard',
    'crm/ingresar'           => 'crm_login',
    'crm/salir'              => 'crm_logout',
    'crm/clientes'           => 'crm_clients',
    'crm/clientes/nuevo'     => 'crm_client_form',
    'crm/clientes/(\d+)'     => 'crm_client',
    'crm/clientes/(\d+)/editar' => 'crm_client_form',
    'crm/clientes/(\d+)/eliminar' => 'crm_client_delete',
    'crm/consultas'          => 'crm_inquiries',
    'crm/consultas/(\d+)/estado' => 'crm_inquiry_status',
    'crm/presupuestos'       => 'crm_quotes',
    'crm/presupuestos/nuevo' => 'crm_quote_form',
    'crm/presupuestos/(\d+)' => 'crm_quote',
    'crm/presupuestos/(\d+)/editar' => 'crm_quote_form',
    'crm/presupuestos/(\d+)/enviar' => 'crm_quote_send',
    'crm/presupuestos/(\d+)/estado' => 'crm_quote_status',
    'crm/presupuestos/(\d+)/duplicar' => 'crm_quote_duplicate',
    'crm/presupuestos/(\d+)/eliminar' => 'crm_quote_delete',
    'crm/presupuestos/(\d+)/pdf' => 'crm_quote_pdf',
    'crm/seguimientos'       => 'crm_followups',
    'crm/seguimientos/nuevo' => 'crm_activity_add',
    'crm/seguimientos/(\d+)/hecho' => 'crm_activity_done',
    'crm/seguimientos/(\d+)/eliminar' => 'crm_activity_delete',
    'crm/catalogo'           => 'crm_catalog',
    'crm/ajustes'            => 'crm_settings',
    'crm/medicion'           => 'crm_tracking',
    'crm/usuarios'           => 'crm_users',
    'crm/cuenta'             => 'crm_account',
    'crm/buscar'             => 'crm_search',
    'crm/api/productos'      => 'crm_api_products',
    'crm/correo'             => 'crm_mail_list',
    'crm/correo/nuevo'       => 'crm_mail_compose',
    'crm/correo/plantillas'  => 'crm_mail_templates',
    'crm/correo/(\d+)'       => 'crm_mail_view',
];

foreach ($routes as $pattern => $handler) {
    if (preg_match('#^' . $pattern . '$#', $path, $m)) {
        array_shift($m);
        try {
            $handler(...array_map(fn($x) => ctype_digit($x) ? (int)$x : $x, $m));
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            http_response_code(500);
            echo cfg('debug') ? '<pre>' . e($ex->getMessage()) . '</pre>' : 'Error de base de datos.';
        }
        exit;
    }
}

site_404();
