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

/** Agrega las columnas de moneda por ítem en instalaciones anteriores a esta función. */
function moneda_schema(): void
{
    if (setting('moneda_item_v1')) return;
    foreach (['quote_items' => ['currency', 'VARCHAR(3) NULL'], 'quotes' => ['total_alt', 'DECIMAL(14,2) NOT NULL DEFAULT 0']] as $table => [$col, $def]) {
        $has = function () use ($table, $col): bool {
            try { q("SELECT $col FROM $table LIMIT 1"); return true; } catch (PDOException $e) { return false; }
        };
        if ($has()) continue;
        try {
            db()->exec("ALTER TABLE $table ADD COLUMN $col $def");
        } catch (PDOException $e) {
            if (!$has()) throw $e; // otra visita pudo agregarla al mismo tiempo
        }
    }
    setting_set('moneda_item_v1', now());
}

/** Moneda de un ítem. Los ítems anteriores a esta función usan la del presupuesto. */
function item_currency(array $it, array $q): string
{
    return ($it['currency'] ?? '') ?: $q['currency'];
}

function other_currency(string $cur): string
{
    return $cur === 'USD' ? 'ARS' : 'USD';
}

/**
 * Totales por moneda: ['ARS' => ['sub', 'disc', 'tax', 'total'], 'USD' => …]. No se convierte entre monedas.
 * La moneda principal va primero; una moneda sin importe no se incluye, salvo que todo esté en cero.
 */
function quote_sums(array $q, array $items): array
{
    $sub = [];
    foreach ($items as $it) {
        $cur = item_currency($it, $q);
        $sub[$cur] = ($sub[$cur] ?? 0) + $it['qty'] * $it['unit_price'] * (1 - $it['discount_pct'] / 100);
    }
    $out = [];
    foreach ([$q['currency'], other_currency($q['currency'])] as $cur) {
        if (round($sub[$cur] ?? 0, 2) == 0) continue;
        $disc = $sub[$cur] * (float)$q['discount_pct'] / 100;
        $tax = ($sub[$cur] - $disc) * (float)$q['tax_pct'] / 100;
        $out[$cur] = ['sub' => $sub[$cur], 'disc' => $disc, 'tax' => $tax, 'total' => $sub[$cur] - $disc + $tax];
    }
    return $out ?: [$q['currency'] => ['sub' => 0, 'disc' => 0, 'tax' => 0, 'total' => 0]];
}

/** Total de un presupuesto en una moneda. */
function quote_amount(array $q, string $cur): float
{
    return (float)($q['currency'] === $cur ? $q['total'] : $q['total_alt']);
}

/** Lo mismo que quote_amount(), para consultas SQL. */
function quote_amount_sql(string $cur, string $alias = 'quotes'): string
{
    return "CASE WHEN $alias.currency = '$cur' THEN $alias.total ELSE $alias.total_alt END";
}

/** Total como texto; con dos monedas, "$ 100,00 + US$ 50,00". */
function quote_total(array $q): string
{
    $alt = other_currency($q['currency']);
    return money($q['total'], $q['currency']) . (quote_amount($q, $alt) != 0 ? ' + ' . money(quote_amount($q, $alt), $alt) : '');
}

/** Suma en pesos y en dólares, sin mostrar la que está en cero. */
function money_both(float $ars, float $usd): string
{
    if (!$usd) return money($ars);
    return ($ars ? money($ars) . ' + ' : '') . money($usd, 'USD');
}

/** Recalcula los totales de un presupuesto a partir de sus ítems. */
function quote_recalc(int $id): void
{
    $q = row('SELECT * FROM quotes WHERE id = ?', [$id]);
    $sums = quote_sums($q, rows('SELECT * FROM quote_items WHERE quote_id = ?', [$id]));
    // Si nada quedó en la moneda principal, pasa a serlo la que se usó
    $cur = array_key_first($sums);
    update('quotes', $id, [
        'currency'  => $cur,
        'subtotal'  => round($sums[$cur]['sub'], 2),
        'total'     => round($sums[$cur]['total'], 2),
        'total_alt' => round($sums[other_currency($cur)]['total'] ?? 0, 2),
        'updated_at' => now(),
    ]);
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
