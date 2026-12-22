<?php
const ROLES = ['vendedor' => 'Ventas', 'admin' => 'Administración'];
/** Lógica de negocio del CRM. */

const CLIENT_TYPES = ['particular' => 'Particular', 'empresa' => 'Empresa', 'estudio' => 'Estudio / profesional'];
const CLIENT_STAGES = ['prospecto' => 'Prospecto', 'activo' => 'Cliente', 'recurrente' => 'Recurrente', 'inactivo' => 'Inactivo'];
const CLIENT_SOURCES = ['web' => 'Sitio web', 'whatsapp' => 'WhatsApp', 'showroom' => 'Showroom', 'instagram' => 'Instagram', 'google' => 'Google Ads', 'referido' => 'Referido', 'profesional' => 'Profesional', 'otro' => 'Otro'];
const QUOTE_STATUS = [
    'borrador'  => 'Borrador',
    'enviado'   => 'Enviado',
    'visto'     => 'Visto',
    'negociacion' => 'En negociación',
    'aceptado'  => 'Aceptado',
    'rechazado' => 'Rechazado',
    'vencido'   => 'Vencido',
];
const QUOTE_OPEN = ['borrador', 'enviado', 'visto', 'negociacion'];
const ACT_TYPES = ['nota' => 'Nota', 'llamada' => 'Llamada', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'visita' => 'Visita al showroom', 'replanteo' => 'Replanteo en obra', 'tarea' => 'Tarea', 'sistema' => 'Movimiento'];
const UNITS = ['m2' => 'm²', 'ml' => 'ml', 'u' => 'u.', 'caja' => 'caja', 'gl' => 'gl.'];
const INTERESTS = ['Pisos de madera', 'Decks', 'Vinílicos', 'Revestimientos', 'Escaleras', 'Otro'];

function quote_number(): string
{
    $year = date('Y');
    $prefix = setting('quote_prefix', 'PP');
    $last = val("SELECT number FROM quotes WHERE number LIKE ? ORDER BY id DESC LIMIT 1", [$prefix . '-' . $year . '-%']);
    $n = $last ? ((int)substr((string)$last, -4)) + 1 : 1;
    return sprintf('%s-%s-%04d', $prefix, $year, $n);
}

function quote_token(): string
{
    return rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
}

/** Recalcula los totales de un presupuesto a partir de sus ítems. */
function quote_recalc(int $id): void
{
    $q = row('SELECT * FROM quotes WHERE id = ?', [$id]);
    $sub = (float)val('SELECT COALESCE(SUM(qty * unit_price * (1 - discount_pct / 100)), 0) FROM quote_items WHERE quote_id = ?', [$id]);
    $disc = $sub * ((float)$q['discount_pct'] / 100);
    $net = $sub - $disc;
    $tax = $net * ((float)$q['tax_pct'] / 100);
    update('quotes', $id, ['subtotal' => round($sub, 2), 'total' => round($net + $tax, 2), 'updated_at' => now()]);
}

function log_activity(int $clientId, string $type, string $body, ?int $quoteId = null, ?string $dueAt = null, ?int $userId = null): int
{
    return insert('activities', [
        'client_id' => $clientId,
        'quote_id'  => $quoteId,
        'type'      => $type,
        'body'      => $body,
        'due_at'    => $dueAt,
        'done_at'   => $dueAt ? null : now(),
        'user_id'   => $userId ?? (user()['id'] ?? null),
        'created_at'=> now(),
    ]);
}

/** Crea o encuentra un cliente a partir de una consulta del sitio. */
function client_from_inquiry(array $d): int
{
    $email = strtolower(trim($d['email'] ?? ''));
    $c = $email ? row('SELECT id FROM clients WHERE email = ?', [$email]) : null;
    if (!$c && !empty($d['phone'])) {
        $digits = substr(preg_replace('/\D+/', '', $d['phone']), -8);
        if (strlen($digits) >= 8) {
            foreach (rows('SELECT id, phone FROM clients WHERE phone IS NOT NULL') as $r) {
                if (substr(preg_replace('/\D+/', '', (string)$r['phone']), -8) === $digits) { $c = $r; break; }
            }
        }
    }
    if ($c) {
        update('clients', (int)$c['id'], ['updated_at' => now()]);
        return (int)$c['id'];
    }
    return insert('clients', [
        'type'       => $d['type'] ?? 'particular',
        'name'       => $d['name'],
        'company'    => $d['company'] ?? null,
        'email'      => $email ?: null,
        'phone'      => $d['phone'] ?? null,
        'source'     => $d['source'] ?? 'web',
        'stage'      => 'prospecto',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function stage_badge(string $s): string
{
    return '<span class="tag tag-' . e($s) . '">' . e(CLIENT_STAGES[$s] ?? $s) . '</span>';
}

function status_badge(string $s): string
{
    return '<span class="tag st-' . e($s) . '">' . e(QUOTE_STATUS[$s] ?? $s) . '</span>';
}

/** Marca como vencidos los presupuestos abiertos con validez cumplida. */
function quotes_expire(): void
{
    q("UPDATE quotes SET status = 'vencido' WHERE status IN ('enviado','visto') AND valid_until IS NOT NULL AND valid_until < ?", [date('Y-m-d')]);
}

function quote_public_url(array $q): string
{
    return rtrim((string)cfg('app_url', ''), '/') . '/p/' . $q['token'];
}
