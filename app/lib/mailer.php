<?php
/**
 * Envío de mails. Usa SMTP si está configurado (recomendado en Hostinger:
 * smtp.hostinger.com, puerto 465, SSL, con una casilla del dominio);
 * si no, usa mail() de PHP.
 */

function send_mail(string $to, string $subject, string $html, ?string $replyTo = null): bool
{
    $fromEmail = (string)cfg('mail.from', 'info@primerpiso.ar');
    $fromName  = (string)cfg('mail.from_name', 'Primer Piso');
    $text = trim(html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>|<\/p>|<\/tr>/i', "\n", $html)), ENT_QUOTES, 'UTF-8'));
    $boundary = 'pp' . bin2hex(random_bytes(8));
    $encSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $encName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';

    $headers = [
        'From: ' . $encName . ' <' . $fromEmail . '>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        'Date: ' . date('r'),
        'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . (explode('@', $fromEmail)[1] ?? 'localhost') . '>',
    ];
    if ($replyTo) $headers[] = 'Reply-To: ' . $replyTo;

    $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
          . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html))
          . "--$boundary--\r\n";

    if (cfg('mail.smtp_host')) {
        return smtp_send($to, $encSubject, $headers, $body, $fromEmail);
    }
    $ok = @mail($to, $encSubject, $body, implode("\r\n", $headers), '-f' . $fromEmail);
    if (!$ok) $ok = @mail($to, $encSubject, $body, implode("\r\n", $headers));
    if (!$ok) error_log('mail() falló para ' . $to . ': ' . (error_get_last()['message'] ?? 'sin detalle'));
    return $ok;
}

function smtp_send(string $to, string $subject, array $headers, string $body, string $from): bool
{
    $host = cfg('mail.smtp_host');
    $port = (int)cfg('mail.smtp_port', 465);
    $secure = cfg('mail.smtp_secure', 'ssl');
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $fp = @stream_socket_client($remote, $errno, $err, 15);
    if (!$fp) { error_log("SMTP: $err"); return false; }
    stream_set_timeout($fp, 15);
    $read = function () use ($fp) {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $data;
    };
    $cmd = function (string $c, array $ok) use ($fp, $read) {
        fwrite($fp, $c . "\r\n");
        $r = $read();
        if (!in_array((int)substr($r, 0, 3), $ok, true)) throw new RuntimeException('SMTP ' . trim($r));
        return $r;
    };
    try {
        $read();
        $ehlo = 'EHLO ' . (parse_url((string)cfg('app_url', 'http://localhost'), PHP_URL_HOST) ?: 'localhost');
        $cmd($ehlo, [250]);
        if ($secure === 'tls') {
            $cmd('STARTTLS', [220]);
            stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $cmd($ehlo, [250]);
        }
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode((string)cfg('mail.smtp_user')), [334]);
        $cmd(base64_encode((string)cfg('mail.smtp_pass')), [235]);
        $cmd('MAIL FROM:<' . $from . '>', [250]);
        foreach (array_map('trim', explode(',', $to)) as $rcpt) $cmd('RCPT TO:<' . $rcpt . '>', [250, 251]);
        $cmd('DATA', [354]);
        $msg = 'To: ' . $to . "\r\nSubject: " . $subject . "\r\n" . implode("\r\n", $headers) . "\r\n\r\n" . $body;
        $msg = preg_replace('/^\./m', '..', $msg);
        $cmd($msg . "\r\n.", [250]);
        $cmd('QUIT', [221]);
        fclose($fp);
        return true;
    } catch (Throwable $e) {
        error_log($e->getMessage());
        fclose($fp);
        return false;
    }
}

/** Plantilla de mail con la identidad de Primer Piso. */
function mail_layout(string $title, string $inner): string
{
    $logo = rtrim((string)cfg('app_url', ''), '/') . '/assets/img/logo.png';
    return '<!doctype html><html><body style="margin:0;background:#f3f2ee;font-family:Helvetica,Arial,sans-serif;color:#2e382f">'
        . '<table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f2ee;padding:32px 12px"><tr><td align="center">'
        . '<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #dcd9d0">'
        . '<tr><td style="padding:28px 36px;border-bottom:1px solid #e7e4dc"><img src="' . e($logo) . '" alt="Primer Piso" width="190" style="display:block"></td></tr>'
        . '<tr><td style="padding:36px"><h1 style="font-weight:400;font-size:24px;margin:0 0 18px;color:#2e382f">' . e($title) . '</h1>'
        . '<div style="font-size:15px;line-height:1.6;color:#45504a">' . $inner . '</div></td></tr>'
        . '<tr><td style="padding:22px 36px;border-top:1px solid #e7e4dc;font-size:12px;color:#7b847e">Primer Piso · Av. del Libertador 6600, Núñez, CABA · +54 11 4896 4896 · info@primerpiso.ar</td></tr>'
        . '</table></td></tr></table></body></html>';
}
