<?php
/** Controladores del CRM (/crm). */

function crm_render(string $view, array $data = []): void
{
    header('X-Robots-Tag: noindex, nofollow');
    $data += ['title' => 'CRM', 'nav' => ''];
    $data['me'] = user();
    $data['badges'] = [
        'consultas' => (int)val("SELECT COUNT(*) FROM inquiries WHERE status = 'nueva'"),
        'seguimientos' => (int)val('SELECT COUNT(*) FROM activities WHERE done_at IS NULL AND due_at IS NOT NULL AND due_at <= ?', [date('Y-m-d 23:59:59')]),
    ];
    render('crm/layout', 'crm/' . $view, $data);
}

/* ---------- Acceso ---------- */

function crm_login(): void
{
    if (user()) redirect('crm');
    $error = null;
    if (method() === 'POST') {
        csrf_check();
        if (attempt_login(input('email'), (string)($_POST['password'] ?? ''))) {
            $to = $_SESSION['after_login'] ?? '';
            unset($_SESSION['after_login']);
            redirect(is_string($to) && str_starts_with($to, base_path() . '/crm') ? $to : 'crm');
        }
        $error = 'Email o contraseña incorrectos.';
    }
    echo view('crm/login', ['error' => $error, 'email' => input('email')]);
}

function crm_logout(): void
{
    logout();
    redirect('crm/ingresar');
}

/* ---------- Tablero ---------- */

function crm_dashboard(): void
{
    require_login();
    quotes_expire();
    $month = date('Y-m-01');
    $kpi = [
        'abiertos_n'  => (int)val("SELECT COUNT(*) FROM quotes WHERE status IN ('enviado','visto','negociacion')"),
        'abiertos_m'  => (float)val('SELECT COALESCE(SUM(' . quote_amount_sql('ARS') . "),0) FROM quotes WHERE status IN ('enviado','visto','negociacion')"),
        'abiertos_usd' => (float)val('SELECT COALESCE(SUM(' . quote_amount_sql('USD') . "),0) FROM quotes WHERE status IN ('enviado','visto','negociacion')"),
        'ganado_m'    => (float)val('SELECT COALESCE(SUM(' . quote_amount_sql('ARS') . "),0) FROM quotes WHERE status = 'aceptado' AND decided_at >= ?", [$month]),
        'ganado_usd'  => (float)val('SELECT COALESCE(SUM(' . quote_amount_sql('USD') . "),0) FROM quotes WHERE status = 'aceptado' AND decided_at >= ?", [$month]),
        'ganado_n'    => (int)val("SELECT COUNT(*) FROM quotes WHERE status = 'aceptado' AND decided_at >= ?", [$month]),
        'clientes_mes'=> (int)val('SELECT COUNT(*) FROM clients WHERE created_at >= ?', [$month]),
        'consultas'   => (int)val("SELECT COUNT(*) FROM inquiries WHERE status = 'nueva'"),
    ];
    $decided = (int)val("SELECT COUNT(*) FROM quotes WHERE status IN ('aceptado','rechazado') AND decided_at >= ?", [date('Y-m-d', strtotime('-90 days'))]);
    $won = (int)val("SELECT COUNT(*) FROM quotes WHERE status = 'aceptado' AND decided_at >= ?", [date('Y-m-d', strtotime('-90 days'))]);
    $kpi['conversion'] = $decided ? round($won / $decided * 100) : null;

    $pipeline = [];
    foreach (['borrador', 'enviado', 'visto', 'negociacion', 'aceptado'] as $s) {
        $pipeline[$s] = row('SELECT COUNT(*) n, COALESCE(SUM(' . quote_amount_sql('ARS') . '),0) m, COALESCE(SUM(' . quote_amount_sql('USD') . '),0) usd FROM quotes WHERE status = ?' . ($s === 'aceptado' ? ' AND decided_at >= ?' : ''), $s === 'aceptado' ? [$s, $month] : [$s]);
    }
    $agenda = rows('SELECT a.*, c.name client_name FROM activities a JOIN clients c ON c.id = a.client_id WHERE a.done_at IS NULL AND a.due_at IS NOT NULL ORDER BY a.due_at LIMIT 8');
    $inquiries = rows("SELECT i.*, c.name client_name, c.type client_type FROM inquiries i JOIN clients c ON c.id = i.client_id WHERE i.status = 'nueva' ORDER BY i.created_at DESC LIMIT 6");
    $recent = rows('SELECT q.*, c.name client_name FROM quotes q JOIN clients c ON c.id = q.client_id ORDER BY q.updated_at DESC LIMIT 7');
    $stale = rows("SELECT q.*, c.name client_name FROM quotes q JOIN clients c ON c.id = q.client_id WHERE q.status IN ('enviado','visto') AND q.sent_at <= ? AND NOT EXISTS (SELECT 1 FROM activities a WHERE a.quote_id = q.id AND a.created_at > q.sent_at AND a.type <> 'sistema') ORDER BY q.sent_at LIMIT 5", [date('Y-m-d H:i:s', strtotime('-3 days'))]);
    crm_render('dashboard', compact('kpi', 'pipeline', 'agenda', 'inquiries', 'recent', 'stale') + ['nav' => 'tablero', 'title' => 'Tablero']);
}

/* ---------- Clientes ---------- */

function crm_clients(): void
{
    require_login();
    $where = ['1=1'];
    $p = [];
    $s = input('q');
    if ($s !== '') {
        $where[] = '(c.name LIKE ? OR c.company LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)';
        array_push($p, "%$s%", "%$s%", "%$s%", "%$s%");
    }
    if (isset(CLIENT_STAGES[input('etapa')])) { $where[] = 'c.stage = ?'; $p[] = input('etapa'); }
    if (isset(CLIENT_TYPES[input('tipo')])) { $where[] = 'c.type = ?'; $p[] = input('tipo'); }
    $list = rows('SELECT c.*,
        (SELECT COUNT(*) FROM quotes q WHERE q.client_id = c.id) quotes_n,
        (SELECT COALESCE(SUM(' . quote_amount_sql('ARS', 'q') . '),0) FROM quotes q WHERE q.client_id = c.id AND q.status = \'aceptado\') won,
        (SELECT COALESCE(SUM(' . quote_amount_sql('USD', 'q') . '),0) FROM quotes q WHERE q.client_id = c.id AND q.status = \'aceptado\') won_usd,
        (SELECT MIN(due_at) FROM activities a WHERE a.client_id = c.id AND a.done_at IS NULL AND a.due_at IS NOT NULL) next_due
        FROM clients c WHERE ' . implode(' AND ', $where) . ' ORDER BY c.updated_at DESC LIMIT 500', $p);
    $counts = [];
    foreach (rows('SELECT stage, COUNT(*) n FROM clients GROUP BY stage') as $r) $counts[$r['stage']] = (int)$r['n'];
    crm_render('clients', ['list' => $list, 'counts' => $counts, 'nav' => 'clientes', 'title' => 'Clientes']);
}

function crm_client(int $id): void
{
    require_login();
    $c = row('SELECT c.*, u.name owner_name FROM clients c LEFT JOIN users u ON u.id = c.owner_id WHERE c.id = ?', [$id]);
    if (!$c) site_404();
    $quotes = rows('SELECT * FROM quotes WHERE client_id = ? ORDER BY created_at DESC', [$id]);
    $acts = rows('SELECT a.*, u.name user_name, q.number quote_number FROM activities a LEFT JOIN users u ON u.id = a.user_id LEFT JOIN quotes q ON q.id = a.quote_id WHERE a.client_id = ? ORDER BY COALESCE(a.done_at, a.due_at, a.created_at) DESC, a.id DESC', [$id]);
    $pending = array_values(array_filter($acts, fn($a) => !$a['done_at']));
    $done = array_values(array_filter($acts, fn($a) => $a['done_at']));
    $inq = rows('SELECT * FROM inquiries WHERE client_id = ? ORDER BY created_at DESC', [$id]);
    correo_schema();
    $mails = rows('SELECT id, subject, created_at, status, test_mode FROM emails WHERE client_id = ? ORDER BY created_at DESC, id DESC LIMIT 8', [$id]);
    $sum = fn(array $st, string $cur) => array_sum(array_map(fn($q) => in_array($q['status'], $st, true) ? quote_amount($q, $cur) : 0, $quotes));
    $won = money_both($sum(['aceptado'], 'ARS'), $sum(['aceptado'], 'USD'));
    $open = money_both($sum(QUOTE_OPEN, 'ARS'), $sum(QUOTE_OPEN, 'USD'));
    crm_render('client', compact('c', 'quotes', 'pending', 'done', 'inq', 'won', 'open', 'mails') + ['nav' => 'clientes', 'title' => $c['name']]);
}

function crm_client_form(?int $id = null): void
{
    $me = require_login();
    $c = $id ? row('SELECT * FROM clients WHERE id = ?', [$id]) : null;
    if ($id && !$c) site_404();
    $errors = [];
    if (method() === 'POST') {
        csrf_check();
        $d = [
            'type' => isset(CLIENT_TYPES[input('type')]) ? input('type') : 'particular',
            'name' => mb_substr(input('name'), 0, 160),
            'company' => mb_substr(input('company'), 0, 160) ?: null,
            'cuit' => mb_substr(input('cuit'), 0, 20) ?: null,
            'email' => strtolower(mb_substr(input('email'), 0, 190)) ?: null,
            'phone' => mb_substr(input('phone'), 0, 60) ?: null,
            'address' => mb_substr(input('address'), 0, 255) ?: null,
            'city' => mb_substr(input('city'), 0, 120) ?: null,
            'source' => isset(CLIENT_SOURCES[input('source')]) ? input('source') : null,
            'stage' => isset(CLIENT_STAGES[input('stage')]) ? input('stage') : 'prospecto',
            'owner_id' => (int)input('owner_id') ?: null,
            'notes' => input('notes') ?: null,
            'updated_at' => now(),
        ];
        if ($d['name'] === '') $errors['name'] = 'El nombre es obligatorio.';
        if ($d['email'] && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email inválido.';
        if ($d['email'] && val('SELECT id FROM clients WHERE email = ? AND id <> ?', [$d['email'], $id ?? 0])) $errors['email'] = 'Ya hay un cliente con ese email.';
        if (!$errors) {
            if ($id) {
                if ($c['stage'] !== $d['stage']) log_activity($id, 'sistema', 'Etapa: ' . CLIENT_STAGES[$c['stage']] . ' → ' . CLIENT_STAGES[$d['stage']]);
                update('clients', $id, $d);
                flash('Ficha actualizada.');
            } else {
                $d['created_at'] = now();
                $d['owner_id'] ??= (int)$me['id'];
                $id = insert('clients', $d);
                log_activity($id, 'sistema', 'Cliente creado');
                flash('Cliente creado.');
            }
            redirect('crm/clientes/' . $id);
        }
        $c = array_merge($c ?? [], $d);
    }
    $users = rows('SELECT id, name FROM users WHERE active = 1 ORDER BY name');
    crm_render('client_form', ['c' => $c ?? ['stage' => 'prospecto', 'type' => input('type', 'particular'), 'owner_id' => $me['id']], 'id' => $id, 'errors' => $errors, 'users' => $users, 'nav' => 'clientes', 'title' => $id ? 'Editar cliente' : 'Nuevo cliente']);
}

function crm_client_delete(int $id): void
{
    require_admin();
    if (method() !== 'POST') redirect('crm/clientes/' . $id);
    csrf_check();
    q('DELETE FROM clients WHERE id = ?', [$id]);
    flash('Cliente eliminado.');
    redirect('crm/clientes');
}

/* ---------- Consultas ---------- */

function crm_inquiries(): void
{
    require_login();
    $st = in_array(input('estado'), ['nueva', 'atendida', 'descartada'], true) ? input('estado') : 'nueva';
    $list = rows('SELECT i.*, c.name client_name, c.email, c.phone, c.type client_type, c.company FROM inquiries i JOIN clients c ON c.id = i.client_id WHERE i.status = ? ORDER BY i.created_at DESC LIMIT 300', [$st]);
    $counts = [];
    foreach (rows('SELECT status, COUNT(*) n FROM inquiries GROUP BY status') as $r) $counts[$r['status']] = (int)$r['n'];
    crm_render('inquiries', ['list' => $list, 'st' => $st, 'counts' => $counts, 'nav' => 'consultas', 'title' => 'Consultas']);
}

function crm_inquiry_status(int $id): void
{
    require_login();
    if (method() !== 'POST') redirect('crm/consultas');
    csrf_check();
    $st = in_array(input('status'), ['nueva', 'atendida', 'descartada'], true) ? input('status') : 'atendida';
    q('UPDATE inquiries SET status = ? WHERE id = ?', [$st, $id]);
    $back = input('back');
    redirect(is_string($back) && preg_match('#^crm(/[a-z0-9/-]*)?$#', $back) ? $back : 'crm/consultas');
}

/* ---------- Presupuestos ---------- */

function crm_quotes(): void
{
    require_login();
    quotes_expire();
    $where = ['1=1'];
    $p = [];
    if (isset(QUOTE_STATUS[input('estado')])) { $where[] = 'q.status = ?'; $p[] = input('estado'); }
    elseif (input('estado') === 'abiertos') { $where[] = "q.status IN ('borrador','enviado','visto','negociacion')"; }
    if (($s = input('q')) !== '') { $where[] = '(q.number LIKE ? OR q.title LIKE ? OR c.name LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%"); }
    $list = rows('SELECT q.*, c.name client_name, c.company FROM quotes q JOIN clients c ON c.id = q.client_id WHERE ' . implode(' AND ', $where) . ' ORDER BY q.updated_at DESC LIMIT 500', $p);
    $board = input('vista') === 'tablero';
    $counts = [];
    foreach (rows('SELECT status, COUNT(*) n FROM quotes GROUP BY status') as $r) $counts[$r['status']] = (int)$r['n'];
    crm_render('quotes', ['list' => $list, 'board' => $board, 'counts' => $counts, 'nav' => 'presupuestos', 'title' => 'Presupuestos']);
}

function crm_quote(int $id): void
{
    require_login();
    $q = row('SELECT * FROM quotes WHERE id = ?', [$id]);
    if (!$q) site_404();
    $client = row('SELECT * FROM clients WHERE id = ?', [$q['client_id']]);
    $items = rows('SELECT * FROM quote_items WHERE quote_id = ? ORDER BY position, id', [$id]);
    $acts = rows('SELECT a.*, u.name user_name FROM activities a LEFT JOIN users u ON u.id = a.user_id WHERE a.quote_id = ? ORDER BY a.created_at DESC', [$id]);
    crm_render('quote', compact('q', 'client', 'items', 'acts') + ['nav' => 'presupuestos', 'title' => $q['number']]);
}

function crm_quote_form(?int $id = null): void
{
    $me = require_login();
    $q = $id ? row('SELECT * FROM quotes WHERE id = ?', [$id]) : null;
    if ($id && !$q) site_404();
    $items = $id ? rows('SELECT * FROM quote_items WHERE quote_id = ? ORDER BY position, id', [$id]) : [];
    $errors = [];

    if (method() === 'POST') {
        csrf_check();
        $clientId = (int)input('client_id');
        if (!$clientId && input('new_client_name') !== '') {
            $clientId = insert('clients', ['type' => 'particular', 'name' => mb_substr(input('new_client_name'), 0, 160), 'email' => strtolower(input('new_client_email')) ?: null, 'phone' => input('new_client_phone') ?: null, 'stage' => 'prospecto', 'source' => 'showroom', 'owner_id' => $me['id'], 'created_at' => now(), 'updated_at' => now()]);
            log_activity($clientId, 'sistema', 'Cliente creado desde un presupuesto');
        }
        $d = [
            'client_id' => $clientId,
            'title' => mb_substr(input('title'), 0, 200),
            'work_address' => mb_substr(input('work_address'), 0, 255) ?: null,
            'issue_date' => input('issue_date') ?: date('Y-m-d'),
            'valid_until' => input('valid_until') ?: null,
            'currency' => input('currency') === 'USD' ? 'USD' : 'ARS',
            'discount_pct' => max(0, min(100, parse_num(input('discount_pct')))),
            'tax_pct' => max(0, min(100, parse_num(input('tax_pct')))),
            'intro' => input('intro') ?: null,
            'conditions' => input('conditions') ?: null,
            'internal_notes' => input('internal_notes') ?: null,
            'updated_at' => now(),
        ];
        if (!$clientId || !row('SELECT id FROM clients WHERE id = ?', [$clientId])) $errors['client_id'] = 'Elegí un cliente.';
        if ($d['title'] === '') $errors['title'] = 'Poné un título.';
        $rowsIn = [];
        foreach ((array)($_POST['items'] ?? []) as $it) {
            if (!is_array($it) || trim((string)($it['description'] ?? '')) === '') continue;
            $rowsIn[] = [
                'product_id' => (int)($it['product_id'] ?? 0) ?: null,
                'description' => mb_substr(trim((string)$it['description']), 0, 255),
                'detail' => mb_substr(trim((string)($it['detail'] ?? '')), 0, 255) ?: null,
                'unit' => isset(UNITS[$it['unit'] ?? '']) ? $it['unit'] : 'u',
                'qty' => parse_num($it['qty'] ?? 1),
                'unit_price' => parse_num($it['unit_price'] ?? 0),
                'currency' => in_array($it['currency'] ?? '', ['ARS', 'USD'], true) ? $it['currency'] : $d['currency'],
                'discount_pct' => max(0, min(100, parse_num($it['discount_pct'] ?? 0))),
            ];
        }
        if (!$rowsIn) $errors['items'] = 'Agregá al menos un ítem.';

        if (!$errors) {
            db()->beginTransaction();
            if ($id) {
                update('quotes', $id, $d);
                q('DELETE FROM quote_items WHERE quote_id = ?', [$id]);
            } else {
                $d += ['number' => quote_number(), 'token' => quote_token(), 'status' => 'borrador', 'created_by' => $me['id'], 'created_at' => now()];
                $id = insert('quotes', $d);
                log_activity($clientId, 'sistema', 'Presupuesto ' . $d['number'] . ' creado', $id);
            }
            foreach ($rowsIn as $i => $r) insert('quote_items', $r + ['quote_id' => $id, 'position' => $i]);
            quote_recalc($id);
            update('clients', $clientId, ['updated_at' => now()]);
            db()->commit();
            flash('Presupuesto guardado.');
            redirect('crm/presupuestos/' . $id);
        }
        $q = array_merge($q ?? [], $d);
        $items = $rowsIn;
    }

    if (!$q) {
        $days = (int)setting('quote_valid_days', '15');
        $q = ['client_id' => (int)input('cliente'), 'issue_date' => date('Y-m-d'), 'valid_until' => date('Y-m-d', strtotime("+$days days")), 'currency' => 'ARS', 'discount_pct' => 0, 'tax_pct' => (float)setting('quote_tax', '0'), 'intro' => setting('quote_intro'), 'conditions' => setting('quote_conditions'), 'title' => '', 'work_address' => ''];
    }
    $clients = rows('SELECT id, name, company FROM clients ORDER BY name');
    crm_render('quote_form', ['q' => $q, 'id' => $id, 'items' => $items, 'errors' => $errors, 'clients' => $clients, 'nav' => 'presupuestos', 'title' => $id ? 'Editar ' . $q['number'] : 'Nuevo presupuesto']);
}

function crm_quote_send(int $id): void
{
    $me = require_login();
    $q = row('SELECT * FROM quotes WHERE id = ?', [$id]);
    if (!$q || method() !== 'POST') redirect('crm/presupuestos/' . $id);
    csrf_check();
    $client = row('SELECT * FROM clients WHERE id = ?', [$q['client_id']]);
    $via = input('via');
    $wasDraft = $q['status'] === 'borrador';
    $set = ['updated_at' => now(), 'sent_at' => $q['sent_at'] ?: now()];
    if ($wasDraft || $q['status'] === 'vencido') $set['status'] = 'enviado';
    $link = quote_public_url($q);

    if ($via === 'email') {
        $to = input('to') ?: $client['email'];
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) { flash('El cliente no tiene un email válido.', 'err'); redirect('crm/presupuestos/' . $id); }
        $msg = input('message') ?: ('Hola ' . explode(' ', $client['name'])[0] . ', te compartimos el presupuesto para ' . $q['title'] . '.');
        $html = mail_layout('Presupuesto ' . $q['number'],
            '<p style="white-space:pre-line">' . e($msg) . '</p>'
            . '<p style="margin:28px 0"><a href="' . e($link) . '" style="background:#2e382f;color:#fff;padding:14px 22px;text-decoration:none;display:inline-block">Ver presupuesto</a></p>'
            . '<p style="color:#7b847e;font-size:13px">Total: ' . e(quote_total($q)) . ($q['valid_until'] ? ' · Válido hasta ' . e(fecha($q['valid_until'])) : '') . '</p>'
            . '<p>' . e($me['name']) . '<br>Primer Piso</p>');
        [$ok, $dest] = correo_send($client, $q, $me, $to, 'Presupuesto ' . $q['number'] . ' · Primer Piso', $msg, null, $html);
        if (!$ok) {
            flash('No se pudo enviar el mail. Revisá la configuración de correo en Ajustes.', 'err');
            redirect('crm/presupuestos/' . $id);
        }
        update('quotes', $id, $set);
        flash(correo_prueba() ? 'Modo prueba: el presupuesto te llegó a ' . $dest . ', no al cliente.' : 'Presupuesto enviado a ' . $to . '.');
    } else {
        update('quotes', $id, $set);
        log_activity((int)$client['id'], 'whatsapp', 'Presupuesto ' . $q['number'] . ' compartido por WhatsApp', $id);
    }
    // Seguimiento automático a los N días
    $days = (int)setting('followup_days', '3');
    if ($days > 0 && $wasDraft) {
        log_activity((int)$client['id'], 'tarea', 'Hacer seguimiento del presupuesto ' . $q['number'], $id, date('Y-m-d 10:00:00', strtotime("+$days days")));
    }
    if ($via === 'whatsapp') {
        $txt = 'Hola ' . explode(' ', $client['name'])[0] . '! Te comparto el presupuesto de Primer Piso para ' . $q['title'] . ': ' . $link;
        redirect(wa_link($txt, $client['phone'] ?: ''));
    }
    redirect('crm/presupuestos/' . $id);
}

function crm_quote_status(int $id): void
{
    require_login();
    $q = row('SELECT * FROM quotes WHERE id = ?', [$id]);
    if (!$q || method() !== 'POST') redirect('crm/presupuestos/' . $id);
    csrf_check();
    $st = input('status');
    if (!isset(QUOTE_STATUS[$st])) redirect('crm/presupuestos/' . $id);
    $set = ['status' => $st, 'updated_at' => now()];
    if (in_array($st, ['aceptado', 'rechazado'], true)) { $set['decided_at'] = now(); $set['decision_note'] = input('note') ?: null; }
    update('quotes', $id, $set);
    log_activity((int)$q['client_id'], 'sistema', 'Presupuesto ' . $q['number'] . ': ' . QUOTE_STATUS[$q['status']] . ' → ' . QUOTE_STATUS[$st] . (input('note') ? "\n" . input('note') : ''), $id);
    if ($st === 'aceptado') {
        q("UPDATE clients SET stage = CASE WHEN stage = 'activo' THEN 'recurrente' WHEN stage = 'prospecto' THEN 'activo' ELSE stage END, updated_at = ? WHERE id = ?", [now(), $q['client_id']]);
        q("UPDATE activities SET done_at = ? WHERE quote_id = ? AND done_at IS NULL", [now(), $id]);
    }
    flash('Estado actualizado: ' . QUOTE_STATUS[$st] . '.');
    $back = input('back');
    redirect(is_string($back) && preg_match('#^crm(/[a-z0-9/-]*)?(\?[a-z=&]*)?$#', $back) ? $back : 'crm/presupuestos/' . $id);
}

function crm_quote_duplicate(int $id): void
{
    $me = require_login();
    $q = row('SELECT * FROM quotes WHERE id = ?', [$id]);
    if (!$q || method() !== 'POST') redirect('crm/presupuestos');
    csrf_check();
    $days = (int)setting('quote_valid_days', '15');
    $new = $q;
    unset($new['id']);
    $new = array_merge($new, ['number' => quote_number(), 'token' => quote_token(), 'status' => 'borrador', 'title' => $q['title'] . ' (copia)', 'issue_date' => date('Y-m-d'), 'valid_until' => date('Y-m-d', strtotime("+$days days")), 'sent_at' => null, 'viewed_at' => null, 'decided_at' => null, 'decision_note' => null, 'created_by' => $me['id'], 'created_at' => now(), 'updated_at' => now()]);
    $nid = insert('quotes', $new);
    foreach (rows('SELECT * FROM quote_items WHERE quote_id = ?', [$id]) as $it) {
        unset($it['id']);
        $it['quote_id'] = $nid;
        insert('quote_items', $it);
    }
    log_activity((int)$q['client_id'], 'sistema', 'Presupuesto ' . $new['number'] . ' creado a partir de ' . $q['number'], $nid);
    flash('Copia creada como borrador.');
    redirect('crm/presupuestos/' . $nid . '/editar');
}

function crm_quote_delete(int $id): void
{
    require_admin();
    if (method() !== 'POST') redirect('crm/presupuestos/' . $id);
    csrf_check();
    q('DELETE FROM quotes WHERE id = ?', [$id]);
    flash('Presupuesto eliminado.');
    redirect('crm/presupuestos');
}

/* ---------- Seguimientos ---------- */

function crm_followups(): void
{
    require_login();
    $base = 'SELECT a.*, c.name client_name, c.phone client_phone, q.number quote_number, u.name user_name FROM activities a JOIN clients c ON c.id = a.client_id LEFT JOIN quotes q ON q.id = a.quote_id LEFT JOIN users u ON u.id = a.user_id WHERE a.done_at IS NULL AND a.due_at IS NOT NULL';
    $today = date('Y-m-d');
    $groups = [
        'Vencidos' => rows($base . ' AND a.due_at < ? ORDER BY a.due_at', [$today . ' 00:00:00']),
        'Hoy' => rows($base . ' AND a.due_at BETWEEN ? AND ? ORDER BY a.due_at', [$today . ' 00:00:00', $today . ' 23:59:59']),
        'Próximos 7 días' => rows($base . ' AND a.due_at > ? AND a.due_at <= ? ORDER BY a.due_at', [$today . ' 23:59:59', date('Y-m-d 23:59:59', strtotime('+7 days'))]),
        'Más adelante' => rows($base . ' AND a.due_at > ? ORDER BY a.due_at LIMIT 100', [date('Y-m-d 23:59:59', strtotime('+7 days'))]),
    ];
    $recent = rows("SELECT a.*, c.name client_name, u.name user_name FROM activities a JOIN clients c ON c.id = a.client_id LEFT JOIN users u ON u.id = a.user_id WHERE a.done_at IS NOT NULL AND a.type <> 'sistema' ORDER BY a.done_at DESC LIMIT 15");
    $clients = rows('SELECT id, name FROM clients ORDER BY name');
    crm_render('followups', ['groups' => $groups, 'recent' => $recent, 'clients' => $clients, 'nav' => 'seguimientos', 'title' => 'Seguimientos']);
}

function crm_activity_add(): void
{
    require_login();
    if (method() !== 'POST') redirect('crm/seguimientos');
    csrf_check();
    $cid = (int)input('client_id');
    if (!row('SELECT id FROM clients WHERE id = ?', [$cid]) || input('body') === '') {
        flash('Faltan datos para registrar el seguimiento.', 'err');
        redirect(input('back') ?: 'crm/seguimientos');
    }
    $type = isset(ACT_TYPES[input('type')]) && input('type') !== 'sistema' ? input('type') : 'nota';
    $due = input('due_date') ? input('due_date') . ' ' . (input('due_time') ?: '10:00') . ':00' : null;
    $qid = (int)input('quote_id') ?: null;
    log_activity($cid, $type, mb_substr(input('body'), 0, 4000), $qid, $due);
    update('clients', $cid, ['updated_at' => now()]);
    if ($qid && input('negociacion') && row("SELECT id FROM quotes WHERE id = ? AND status IN ('enviado','visto')", [$qid])) {
        update('quotes', $qid, ['status' => 'negociacion', 'updated_at' => now()]);
    }
    flash($due ? 'Seguimiento agendado.' : 'Registrado en la ficha.');
    $back = input('back');
    redirect(is_string($back) && preg_match('#^crm(/[a-z0-9/-]*)?$#', $back) ? $back : 'crm/clientes/' . $cid);
}

function crm_activity_done(int $id): void
{
    require_login();
    if (method() !== 'POST') redirect('crm/seguimientos');
    csrf_check();
    $a = row('SELECT * FROM activities WHERE id = ?', [$id]);
    if ($a) {
        q('UPDATE activities SET done_at = ? WHERE id = ?', [$a['done_at'] ? null : now(), $id]);
        if (input('result') !== '') log_activity((int)$a['client_id'], 'nota', 'Resultado: ' . mb_substr(input('result'), 0, 2000), $a['quote_id'] ? (int)$a['quote_id'] : null);
    }
    $back = input('back');
    redirect(is_string($back) && preg_match('#^crm(/[a-z0-9/-]*)?$#', $back) ? $back : 'crm/seguimientos');
}

function crm_activity_delete(int $id): void
{
    require_login();
    if (method() !== 'POST') redirect('crm/seguimientos');
    csrf_check();
    $a = row('SELECT * FROM activities WHERE id = ?', [$id]);
    if ($a && $a['type'] !== 'sistema') q('DELETE FROM activities WHERE id = ?', [$id]);
    $back = input('back');
    redirect(is_string($back) && preg_match('#^crm(/[a-z0-9/-]*)?$#', $back) ? $back : 'crm/seguimientos');
}

/* ---------- Catálogo ---------- */

function crm_catalog(): void
{
    require_login();
    if (method() === 'POST') {
        csrf_check();
        if (input('add')) {
            insert('products', ['category' => input('category') ?: 'Otros', 'line' => input('line') ?: 'General', 'name' => mb_substr(input('name'), 0, 160), 'unit' => isset(UNITS[input('unit')]) ? input('unit') : 'u', 'price' => parse_num(input('price')), 'currency' => input('currency') === 'USD' ? 'USD' : 'ARS', 'active' => 1]);
            flash('Producto agregado.');
        } else {
            foreach ((array)($_POST['p'] ?? []) as $pid => $p) {
                if (!is_array($p)) continue;
                update('products', (int)$pid, ['price' => parse_num($p['price'] ?? 0), 'unit' => isset(UNITS[$p['unit'] ?? '']) ? $p['unit'] : 'u', 'currency' => ($p['currency'] ?? '') === 'USD' ? 'USD' : 'ARS', 'active' => !empty($p['active']) ? 1 : 0]);
            }
            flash('Precios guardados.');
        }
        redirect('crm/catalogo' . (input('cat') ? '?cat=' . rawurlencode(input('cat')) : ''));
    }
    $cats = array_column(rows('SELECT DISTINCT category FROM products ORDER BY category'), 'category');
    $cat = in_array(input('cat'), $cats, true) ? input('cat') : ($cats[0] ?? '');
    $s = input('q');
    $list = $s !== ''
        ? rows('SELECT * FROM products WHERE name LIKE ? OR line LIKE ? ORDER BY category, line, name', ["%$s%", "%$s%"])
        : rows('SELECT * FROM products WHERE category = ? ORDER BY line, name', [$cat]);
    crm_render('catalog', ['cats' => $cats, 'cat' => $cat, 'list' => $list, 'nav' => 'catalogo', 'title' => 'Catálogo']);
}

function crm_api_products(): void
{
    require_login();
    header('Content-Type: application/json; charset=utf-8');
    $s = input('q');
    $r = rows('SELECT id, category, line, name, unit, price, currency FROM products WHERE active = 1 AND (name LIKE ? OR line LIKE ?) ORDER BY line, name LIMIT 20', ["%$s%", "%$s%"]);
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
}

/* ---------- Ajustes ---------- */

function crm_settings(): void
{
    $me = require_admin();
    if (method() === 'POST') {
        csrf_check();
        $act = input('act');
        if ($act === 'general') {
            foreach (['notify_email', 'quote_prefix', 'quote_valid_days', 'quote_tax', 'followup_days', 'quote_intro', 'quote_conditions'] as $k) setting_set($k, (string)input($k));
            flash('Ajustes guardados.');
        } elseif ($act === 'media') {
            require_once APP . '/lib/medios.php';
            @set_time_limit(300);
            [$ok, $fail, $left] = media_import(25);
            flash("Bajé $ok archivos" . ($fail ? ", $fail no respondieron" : '') . ($left ? ". Quedan $left: tocá de nuevo." : '. Ya están todos en el servidor.'), $fail ? 'err' : 'ok');
        } elseif ($act === 'smtp') {
            $from = trim((string)input('smtp_from'));
            if ($from !== '' && !filter_var($from, FILTER_VALIDATE_EMAIL)) { flash('Revisá el email del remitente.', 'err'); redirect('crm/ajustes#smtp'); }
            setting_set('smtp_from', $from);
            setting_set('smtp_host', trim((string)input('smtp_host')));
            setting_set('smtp_port', (string)((int)input('smtp_port') ?: 465));
            setting_set('smtp_secure', input('smtp_secure') === 'tls' ? 'tls' : 'ssl');
            setting_set('smtp_user', trim((string)input('smtp_user')));
            $pass = (string)($_POST['smtp_pass'] ?? '');
            if ($pass !== '') setting_set('smtp_pass', mail_secret_seal($pass));
            flash('Casilla guardada. Probala con el botón de mail de prueba.');
            redirect('crm/ajustes#smtp');
        } elseif ($act === 'test_mail') {
            $ok = send_mail($me['email'], 'Prueba de correo · CRM Primer Piso', mail_layout('Prueba de correo', '<p>Si leés esto, el envío de mails del CRM funciona.</p>'));
            flash($ok ? 'Mail de prueba enviado a ' . $me['email'] . '.' : 'No se pudo enviar. Revisá los datos de la casilla en Correo saliente.', $ok ? 'ok' : 'err');
        }
        redirect('crm/ajustes');
    }
    crm_render('settings', ['nav' => 'ajustes', 'title' => 'Presupuestos y avisos']);
}

function crm_users(): void
{
    $me = require_admin();
    if (method() === 'POST') {
        csrf_check();
        $act = input('act');
        $uid = (int)input('id');
        $role = array_key_exists(input('role'), ROLES) ? input('role') : 'vendedor';
        if ($act === 'add') {
            $email = strtolower(input('email'));
            $pass = (string)($_POST['password'] ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 10 || input('name') === '') {
                flash('Completá nombre, email válido y una contraseña de al menos 10 caracteres.', 'err');
            } elseif (val('SELECT id FROM users WHERE email = ?', [$email])) {
                flash('Ya existe un usuario con ese email.', 'err');
            } else {
                insert('users', ['name' => input('name'), 'email' => $email, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'role' => $role, 'active' => 1, 'created_at' => now()]);
                flash('Usuario creado con rol ' . ROLES[$role] . '.');
            }
        } elseif ($act === 'role' && $uid !== (int)$me['id']) {
            q('UPDATE users SET role = ? WHERE id = ?', [$role, $uid]);
            flash('Rol actualizado: ' . ROLES[$role] . '.');
        } elseif ($act === 'toggle' && $uid !== (int)$me['id']) {
            q('UPDATE users SET active = 1 - active WHERE id = ?', [$uid]);
        } elseif ($act === 'pass' && $uid !== (int)$me['id']) {
            $pass = (string)($_POST['password'] ?? '');
            $nom = val('SELECT name FROM users WHERE id = ?', [$uid]);
            if (!$nom) flash('No encontré ese usuario.', 'err');
            elseif (strlen($pass) < 10) flash('La clave necesita al menos 10 caracteres.', 'err');
            else { update('users', $uid, ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)]); flash('Clave de ' . $nom . ' actualizada.'); }
        }
        redirect('crm/usuarios');
    }
    $users = rows('SELECT * FROM users ORDER BY active DESC, name');
    crm_render('users', ['users' => $users, 'nav' => 'usuarios', 'title' => 'Usuarios']);
}

function crm_account(): void
{
    $me = require_login();
    if (method() === 'POST') {
        csrf_check();
        if (input('act') === 'datos' && input('name') !== '') {
            update('users', (int)$me['id'], ['name' => input('name')]);
            flash('Datos guardados.');
        } elseif (input('act') === 'password') {
            $pass = (string)($_POST['password'] ?? '');
            if (strlen($pass) < 10) flash('La contraseña necesita al menos 10 caracteres.', 'err');
            else { update('users', (int)$me['id'], ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)]); flash('Contraseña actualizada.'); }
        }
        redirect('crm/cuenta');
    }
    crm_render('account', ['nav' => 'cuenta', 'title' => 'Mi cuenta']);
}

/* ---------- Búsqueda global ---------- */

function crm_search(): void
{
    require_login();
    $s = input('q');
    $clients = $s !== '' ? rows('SELECT * FROM clients WHERE name LIKE ? OR company LIKE ? OR email LIKE ? OR phone LIKE ? ORDER BY updated_at DESC LIMIT 20', ["%$s%", "%$s%", "%$s%", "%$s%"]) : [];
    $quotes = $s !== '' ? rows('SELECT q.*, c.name client_name FROM quotes q JOIN clients c ON c.id = q.client_id WHERE q.number LIKE ? OR q.title LIKE ? OR c.name LIKE ? ORDER BY q.updated_at DESC LIMIT 20', ["%$s%", "%$s%", "%$s%"]) : [];
    if (count($clients) === 1 && !$quotes) redirect('crm/clientes/' . $clients[0]['id']);
    if (count($quotes) === 1 && !$clients) redirect('crm/presupuestos/' . $quotes[0]['id']);
    crm_render('search', ['s' => $s, 'clients' => $clients, 'quotes' => $quotes, 'title' => 'Buscar']);
}

/* ---------- Correo ---------- */

function crm_mail_list(): void
{
    require_login();
    correo_schema();
    $f = input('f');
    $sql = 'SELECT m.*, c.name client_name, q.number quote_number, u.name user_name FROM emails m LEFT JOIN clients c ON c.id = m.client_id LEFT JOIN quotes q ON q.id = m.quote_id LEFT JOIN users u ON u.id = m.user_id';
    $p = [];
    if ($f !== '') { $sql .= ' WHERE m.subject LIKE ? OR c.name LIKE ? OR m.to_email LIKE ?'; $p = ["%$f%", "%$f%", "%$f%"]; }
    $mails = rows($sql . ' ORDER BY m.created_at DESC, m.id DESC LIMIT 200', $p);
    crm_render('mail', ['mails' => $mails, 'f' => $f, 'test' => correo_prueba(), 'nav' => 'correo', 'title' => 'Correo']);
}

function crm_mail_compose(): void
{
    $me = require_login();
    correo_schema();
    $cid = (int)input('cliente');
    $qid = (int)input('presupuesto');
    $backIn = (string)input('back');
    $safeBack = preg_match('#^crm(/[a-z0-9/_-]*)?$#', $backIn) ? $backIn : '';
    $client = $cid ? row('SELECT * FROM clients WHERE id = ?', [$cid]) : null;
    $quote = $qid ? row('SELECT * FROM quotes WHERE id = ?', [$qid]) : null;
    if ($quote && !$client) $client = row('SELECT * FROM clients WHERE id = ?', [$quote['client_id']]);
    $templates = rows('SELECT * FROM mail_templates ORDER BY position, id');

    if (method() === 'POST') {
        csrf_check();
        if (!$client) { flash('Elegí un cliente.', 'err'); redirect('crm/correo/nuevo'); }
        $to = trim((string)input('to'));
        $subject = trim((string)input('subject'));
        $body = trim((string)input('body'));
        $back = 'crm/correo/nuevo?cliente=' . $client['id'] . ($quote ? '&presupuesto=' . $quote['id'] : '');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) { flash('Revisá el email del destinatario.', 'err'); redirect($back); }
        if ($subject === '' || $body === '') { flash('Completá el asunto y el mensaje.', 'err'); redirect($back); }
        $vars = correo_vars($client, $quote, $me);
        [$ok, $dest] = correo_send($client, $quote, $me, $to, correo_fill($subject, $vars), correo_fill($body, $vars), (int)input('template_id') ?: null);
        if (!$ok) { flash('No se pudo enviar. Revisá la configuración de correo.', 'err'); redirect($back); }
        flash(correo_prueba() ? 'Modo prueba: el correo te llegó a ' . $dest . '.' : 'Correo enviado a ' . $dest . '.');
        redirect($safeBack ?: 'crm/clientes/' . $client['id']);
    }

    $tpl = null;
    $tid = (int)input('plantilla');
    foreach ($templates as $t) if ((int)$t['id'] === $tid) $tpl = $t;
    $vars = correo_vars($client, $quote, $me);
    $clientQuotes = $client ? rows('SELECT id, number, title FROM quotes WHERE client_id = ? ORDER BY created_at DESC', [$client['id']]) : [];
    $clients = $client ? [] : rows("SELECT id, name, email FROM clients WHERE email IS NOT NULL AND email <> '' ORDER BY name");
    crm_render('mail_compose', [
        'client' => $client, 'quote' => $quote, 'templates' => $templates, 'tpl' => $tpl, 'clients' => $clients, 'clientQuotes' => $clientQuotes,
        'subject' => $tpl ? correo_fill($tpl['subject'], $vars) : '', 'body' => $tpl ? correo_fill($tpl['body'], $vars) : '',
        'test' => correo_prueba(), 'back' => $safeBack, 'nav' => 'correo', 'title' => 'Nuevo correo',
    ]);
}

function crm_mail_view(int $id): void
{
    require_login();
    correo_schema();
    $m = row('SELECT m.*, c.name client_name, q.number quote_number, u.name user_name FROM emails m LEFT JOIN clients c ON c.id = m.client_id LEFT JOIN quotes q ON q.id = m.quote_id LEFT JOIN users u ON u.id = m.user_id WHERE m.id = ?', [$id]);
    if (!$m) site_404();
    crm_render('mail_view', ['m' => $m, 'nav' => 'correo', 'title' => $m['subject']]);
}

function crm_mail_templates(): void
{
    $me = require_login();
    correo_schema();
    if (method() === 'POST') {
        csrf_check();
        $act = input('act');
        $id = (int)input('id');
        if ($act === 'modo' && $me['role'] !== 'admin') { flash('El modo de envío lo cambia Administración.', 'err'); redirect('crm/correo/plantillas'); }
        if ($act === 'modo') {
            setting_set('correo_modo', input('modo') === 'real' ? 'real' : 'prueba');
            flash(input('modo') === 'real' ? 'Los correos ahora llegan a los clientes.' : 'Modo prueba activado: los correos te llegan a vos.');
        } elseif ($act === 'save') {
            $d = ['name' => mb_substr(trim((string)input('name')), 0, 120), 'subject' => mb_substr(trim((string)input('subject')), 0, 200), 'body' => trim((string)input('body')), 'updated_at' => now()];
            if ($d['name'] === '' || $d['subject'] === '' || $d['body'] === '') { flash('Completá nombre, asunto y mensaje.', 'err'); redirect('crm/correo/plantillas' . ($id ? '?editar=' . $id : '?nueva=1')); }
            if ($id) { update('mail_templates', $id, $d); flash('Plantilla guardada.'); }
            else { insert('mail_templates', $d + ['position' => (int)val('SELECT COALESCE(MAX(position), 0) + 1 FROM mail_templates'), 'created_at' => now()]); flash('Plantilla creada.'); }
        } elseif ($act === 'delete' && $id) {
            q('DELETE FROM mail_templates WHERE id = ?', [$id]);
            flash('Plantilla eliminada.');
        }
        redirect('crm/correo/plantillas');
    }
    $templates = rows('SELECT * FROM mail_templates ORDER BY position, id');
    $edit = null;
    if ((int)input('editar')) $edit = row('SELECT * FROM mail_templates WHERE id = ?', [(int)input('editar')]);
    crm_render('mail_templates', ['templates' => $templates, 'edit' => $edit, 'nueva' => (bool)input('nueva'), 'test' => correo_prueba(), 'isAdmin' => $me['role'] === 'admin', 'nav' => 'plantillas', 'title' => 'Plantillas de correo']);
}

function crm_quote_pdf(int $id): void
{
    require_login();
    $q = row('SELECT * FROM quotes WHERE id = ?', [$id]);
    if (!$q) site_404();
    quote_pdf_send($q);
}

function crm_tracking(): void
{
    require_admin();
    if (method() === 'POST') {
        csrf_check();
        $gtm = strtoupper(preg_replace('/\s+/', '', (string)input('gtm_id')));
        $ga4 = strtoupper(preg_replace('/\s+/', '', (string)input('ga4_id')));
        $px = preg_replace('/\D+/', '', (string)input('meta_pixel_id'));
        if ($gtm !== '' && !preg_match('/^GTM-[A-Z0-9]{4,12}$/', $gtm)) { flash('El ID de Tag Manager empieza con GTM-, por ejemplo GTM-WHLWD73B.', 'err'); redirect('crm/medicion'); }
        if ($ga4 !== '' && !preg_match('/^G-[A-Z0-9]{4,14}$/', $ga4)) { flash('El ID de Analytics empieza con G-, por ejemplo G-AB12CD34EF.', 'err'); redirect('crm/medicion'); }
        setting_set('gtm_id', $gtm);
        setting_set('ga4_id', $ga4);
        setting_set('meta_pixel_id', $px);
        setting_set('tracking_on', input('tracking_on') ? '1' : '0');
        flash('Medición guardada.');
        redirect('crm/medicion');
    }
    crm_render('tracking', ['ids' => tracking_ids(), 'on' => tracking_on(), 'nav' => 'medicion', 'title' => 'Medición']);
}
