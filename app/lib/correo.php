<?php
/**
 * Correo del CRM: escribir a clientes con plantillas y guardar cada envío en su ficha.
 * Modo prueba (por defecto): cada correo le llega a quien lo escribe, nunca al cliente.
 */

const MAIL_VARS = [
    '{nombre}' => 'Nombre del cliente',
    '{cliente}' => 'Nombre completo',
    '{empresa}' => 'Empresa o estudio',
    '{presupuesto}' => 'Número de presupuesto',
    '{obra}' => 'Obra del presupuesto',
    '{total}' => 'Total del presupuesto',
    '{link}' => 'Link al presupuesto',
    '{vendedor}' => 'Tu nombre',
    '{showroom}' => 'Dirección del showroom',
];

function correo_schema(): void
{
    static $ok = false;
    if ($ok) return;
    $ok = true;
    if (setting('correo_v1')) return;
    $sqlite = db_driver() === 'sqlite';
    $pk = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $tail = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    db()->exec("CREATE TABLE IF NOT EXISTS mail_templates (
        id $pk, name VARCHAR(120) NOT NULL, subject VARCHAR(200) NOT NULL, body TEXT NOT NULL,
        position INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL)$tail");
    db()->exec("CREATE TABLE IF NOT EXISTS emails (
        id $pk, client_id INT NULL, quote_id INT NULL, user_id INT NULL, template_id INT NULL,
        to_email VARCHAR(190) NOT NULL, sent_to VARCHAR(190) NOT NULL, subject VARCHAR(200) NOT NULL, body TEXT NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'enviado', test_mode TINYINT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL)$tail");
    if (!(int)val('SELECT COUNT(*) FROM mail_templates')) {
        $t = [
            ['Seguimiento de presupuesto', 'Tu presupuesto {presupuesto} · Primer Piso', "Hola {nombre},\n\nTe escribo por el presupuesto {presupuesto} para {obra}. ¿Pudiste verlo? Si querés lo repasamos juntos o ajustamos alguna opción.\n\nLo tenés acá: {link}\n\nSaludos,\n{vendedor}\nPrimer Piso"],
            ['Invitación al showroom', 'Te esperamos en el showroom', "Hola {nombre},\n\nPara elegir con tranquilidad, te invitamos a ver y tocar las muestras en nuestro showroom de {showroom}. Abrimos de lunes a viernes de 9 a 18 h y los sábados de 9 a 13 h.\n\nAvisanos qué día te queda bien y te esperamos.\n\nSaludos,\n{vendedor}\nPrimer Piso"],
            ['Presupuesto aceptado', 'Gracias por elegirnos · {presupuesto}', "Hola {nombre},\n\n¡Gracias por elegirnos! Ya tenemos tu presupuesto {presupuesto} aceptado. En los próximos días te escribimos para coordinar la entrega y la colocación.\n\nCualquier duda, estamos a disposición.\n\nSaludos,\n{vendedor}\nPrimer Piso"],
            ['Respuesta a una consulta', 'Tu consulta en Primer Piso', "Hola {nombre},\n\nGracias por escribirnos. Para armarte una propuesta, ¿nos contás los metros aproximados, el ambiente y si hay que retirar el piso actual?\n\nCon eso te enviamos opciones y precios.\n\nSaludos,\n{vendedor}\nPrimer Piso"],
        ];
        foreach ($t as $i => [$n, $s, $b]) insert('mail_templates', ['name' => $n, 'subject' => $s, 'body' => $b, 'position' => $i, 'created_at' => now(), 'updated_at' => now()]);
    }
    if (setting('correo_modo') === null) setting_set('correo_modo', 'prueba');
    setting_set('correo_v1', now());
}

function correo_prueba(): bool
{
    return setting('correo_modo', 'prueba') !== 'real';
}

function correo_vars(?array $client, ?array $quote, array $me): array
{
    $E = content()['empresa'];
    $name = trim(preg_replace('/\s*\(prueba\)\s*$/i', '', (string)($client['name'] ?? '')));
    return [
        '{nombre}' => $name !== '' ? explode(' ', $name)[0] : '',
        '{cliente}' => $name,
        '{empresa}' => (string)($client['company'] ?? ''),
        '{presupuesto}' => (string)($quote['number'] ?? ''),
        '{obra}' => (string)($quote['title'] ?? ''),
        '{total}' => $quote ? money($quote['total'], $quote['currency']) : '',
        '{link}' => $quote ? quote_public_url($quote) : '',
        '{vendedor}' => (string)$me['name'],
        '{showroom}' => $E['direccion'] . ', ' . $E['barrio'],
    ];
}

function correo_fill(string $text, array $vars): string
{
    return strtr($text, $vars);
}

/** Arma el HTML del correo: texto con párrafos y, si hay presupuesto, el botón para verlo. */
function correo_html(string $subject, string $body, ?array $quote): string
{
    $inner = '';
    foreach (preg_split('/\n{2,}/', trim($body)) as $p) {
        $p = e($p);
        $p = preg_replace('~(https?://[^\s<]+)~', '<a href="$1" style="color:#4e8a2f">$1</a>', $p);
        $inner .= '<p style="white-space:pre-line;margin:0 0 16px">' . $p . '</p>';
    }
    if ($quote && !str_contains($body, quote_public_url($quote))) {
        $inner .= '<p style="margin:28px 0"><a href="' . e(quote_public_url($quote)) . '" style="background:#2e382f;color:#fff;padding:14px 22px;text-decoration:none;display:inline-block">Ver presupuesto ' . e($quote['number']) . '</a></p>';
    }
    return mail_layout($subject, $inner);
}

/**
 * Envía y registra. Devuelve [ok, adónde fue].
 * En modo prueba el correo va a quien lo escribe y el asunto lo aclara.
 */
function correo_send(array $client, ?array $quote, array $me, string $to, string $subject, string $body, ?int $templateId = null, ?string $html = null): array
{
    correo_schema();
    $test = correo_prueba();
    $dest = $test ? $me['email'] : $to;
    $subj = $test ? '[Prueba · para ' . $to . '] ' . $subject : $subject;
    $ok = send_mail($dest, $subj, $html ?? correo_html($subject, $body, $quote), $me['email']);
    insert('emails', [
        'client_id' => (int)$client['id'], 'quote_id' => $quote ? (int)$quote['id'] : null, 'user_id' => (int)$me['id'], 'template_id' => $templateId,
        'to_email' => $to, 'sent_to' => $dest, 'subject' => mb_substr($subject, 0, 200), 'body' => $body,
        'status' => $ok ? 'enviado' : 'error', 'test_mode' => $test ? 1 : 0, 'created_at' => now(),
    ]);
    if ($ok) log_activity((int)$client['id'], 'email', 'Correo: ' . $subject . ($test ? ' (modo prueba, llegó a ' . $dest . ')' : ' → ' . $to), $quote ? (int)$quote['id'] : null, null, (int)$me['id']);
    return [$ok, $dest];
}
