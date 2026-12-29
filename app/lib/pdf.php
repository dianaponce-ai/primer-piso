<?php
/** PDF del presupuesto, con logo y pie de página. Usa FPDF (app/vendor/fpdf). */

function pdf_txt(?string $s): string
{
    $s = strtr((string)$s, ['−' => '-', '–' => '-', '—' => '-', '“' => '"', '”' => '"', '’' => "'", '‘' => "'", '…' => '...']);
    $o = @iconv('UTF-8', 'windows-1252//TRANSLIT', $s);
    return $o === false ? $s : $o;
}

function quote_pdf(array $q): string
{
    if (!defined('FPDF_FONTPATH')) define('FPDF_FONTPATH', APP . '/vendor/fpdf/font/');
    require_once APP . '/vendor/fpdf/fpdf.php';
    $client = row('SELECT * FROM clients WHERE id = ?', [$q['client_id']]) ?: [];
    $items = rows('SELECT * FROM quote_items WHERE quote_id = ? ORDER BY position, id', [$q['id']]);
    $E = content()['empresa'];
    $sums = quote_sums($q, $items);
    $multi = count($sums) > 1;
    $site = preg_replace('#^https?://(www\.)?#', '', rtrim((string)cfg('app_url', 'https://primerpiso.ar'), '/'));
    $foot = pdf_txt($E['nombre'] . '  ·  ' . $E['direccion'] . ', ' . $E['barrio'] . '  ·  ' . $E['telefono'] . '  ·  WhatsApp ' . $E['whatsapp_txt'] . '  ·  ' . $E['email']);
    unset($site);

    $pdf = new class('P', 'mm', 'A4') extends FPDF {
        public string $foot = '';
        public string $num = '';
        function Footer(): void
        {
            $this->SetY(-18);
            $this->SetDrawColor(217, 214, 206);
            $this->Line(18, $this->GetY(), 192, $this->GetY());
            $this->Ln(3);
            $this->SetFont('Helvetica', '', 7);
            $this->SetTextColor(123, 132, 126);
            $this->Cell(158, 4, $this->foot, 0, 0, 'L');
            $this->Cell(16, 4, $this->PageNo() . ' / {nb}', 0, 0, 'R');
        }
    };
    $pdf->foot = $foot;
    $pdf->num = pdf_txt($q['number']);
    $pdf->AliasNbPages();
    $pdf->SetMargins(18, 18, 18);
    $pdf->SetAutoPageBreak(true, 24);
    $pdf->SetTitle(pdf_txt('Presupuesto ' . $q['number'] . ' · Primer Piso'));
    $pdf->SetAuthor('Primer Piso');
    $pdf->AddPage();

    $ink = [31, 38, 32]; $soft = [123, 132, 126]; $green = [102, 167, 64]; $line = [217, 214, 206]; $graf = [46, 56, 47]; $paper = [243, 242, 238]; $txt = [74, 84, 76];
    $L = 18; $R = 192; $W = $R - $L;
    $cname = trim(preg_replace('/\s*\(prueba\)\s*$/i', '', (string)($client['name'] ?? '')));

    // Portada oscura con grilla de plano
    $pdf->SetFont('Helvetica', '', 21);
    $titleLines = 0;
    foreach (explode("\n", wordwrap(pdf_txt($q['title']), 200)) as $chunk) $titleLines += max(1, (int)ceil($pdf->GetStringWidth($chunk) / 128));
    $coverH = 52 + $titleLines * 8.6 + 16;
    $pdf->SetFillColor(...$graf); $pdf->Rect(0, 0, 210, $coverH, 'F');
    $pdf->SetDrawColor(53, 63, 54); $pdf->SetLineWidth(0.12);
    for ($x = 7; $x < 210; $x += 7) $pdf->Line($x, 0, $x, $coverH);
    for ($y = 7; $y < $coverH; $y += 7) $pdf->Line(0, $y, 210, $y);
    $pdf->SetFillColor(...$green); $pdf->Rect(0, $coverH - 1.4, 71, 1.4, 'F');
    $pdf->Image(ROOT . '/assets/img/logo-blanco.png', $L, 15, 50);
    $pdf->SetXY($L, 40);
    $pdf->SetFont('Helvetica', '', 7.5); $pdf->SetTextColor(190, 198, 191);
    $pdf->Cell($W, 4, pdf_txt('PROPUESTA  ' . $q['number']), 0, 2);
    $pdf->Ln(3);
    $pdf->SetFont('Helvetica', '', 21); $pdf->SetTextColor(255, 255, 255);
    $pdf->MultiCell(130, 8.6, pdf_txt($q['title']), 0, 'L');
    $pdf->Ln(3);
    $pdf->SetFont('Helvetica', '', 10); $pdf->SetTextColor(205, 211, 206);
    $pdf->Cell($W, 5, pdf_txt('Para ' . $cname . (!empty($client['company']) ? '  ·  ' . $client['company'] : '')), 0, 1);

    // Rótulo
    $y = $coverH; $h = 21;
    $cols = [['Cliente', $cname, trim(($client['email'] ?? '') . ((!empty($client['email']) && !empty($client['phone'])) ? '  ·  ' : '') . ($client['phone'] ?? ''))], ['Obra', $q['work_address'] ?: 'A definir', ''], ['Emitido', fecha($q['issue_date']), ''], ['Válido hasta', $q['valid_until'] ? fecha($q['valid_until']) : '-', ''], ['Total', implode("\n", array_map(fn($c, $t) => money($t['total'], $c), array_keys($sums), $sums)), '']];
    $xs = [0, 54, 94, 121, 148, 210];
    $pdf->SetFillColor(...$paper); $pdf->Rect(148, $y, 62, $h, 'F');
    foreach ($cols as $i => [$lab, $val, $sub]) {
        $x0 = $i === 0 ? $L : $xs[$i] + 4; $cwid = $xs[$i + 1] - $x0 - 3;
        $pdf->SetXY($x0, $y + 4);
        $pdf->SetFont('Helvetica', '', 6.5); $pdf->SetTextColor(...$soft);
        $pdf->Cell($cwid, 3.5, pdf_txt(mb_strtoupper($lab)), 0, 2);
        if ($lab === 'Total') { $pdf->SetFont('Helvetica', '', 13); $pdf->SetTextColor(...$ink); $pdf->MultiCell($R - $x0, $multi ? 5.8 : 7, pdf_txt($val), 0, 'L'); }
        else {
            $pdf->SetFont('Helvetica', 'B', 8.6); $pdf->SetTextColor(...$ink);
            $pdf->MultiCell($cwid, 4, pdf_txt($val), 0, 'L');
            if ($sub) foreach (array_filter([$client['email'] ?? '', $client['phone'] ?? '']) as $sl) { $pdf->SetX($x0); $pdf->SetFont('Helvetica', '', 7); $pdf->SetTextColor(...$soft); $pdf->Cell($cwid, 3.4, pdf_txt($sl), 0, 2); }
        }
        if ($i > 0) { $pdf->SetDrawColor(...$line); $pdf->Line($xs[$i], $y, $xs[$i], $y + $h); }
    }
    $pdf->SetDrawColor(...$ink); $pdf->SetLineWidth(0.3); $pdf->Line(0, $y + $h, 210, $y + $h); $pdf->SetLineWidth(0.2);
    $pdf->SetY($y + $h + 9);

    if ($q['intro']) { $pdf->SetFont('Helvetica', '', 9.5); $pdf->SetTextColor(...$txt); $pdf->MultiCell(150, 5, pdf_txt($q['intro']), 0, 'L'); $pdf->Ln(6); }

    // Partidas
    $w = [12, 82, 22, 29, 29];
    $head = function () use ($pdf, $w, $soft, $ink, $L, $R) {
        $pdf->SetFont('Helvetica', '', 6.5); $pdf->SetTextColor(...$soft);
        $pdf->SetX($L);
        $pdf->Cell($w[0] + $w[1], 5, 'PARTIDA', 0, 0, 'L');
        foreach (['CANTIDAD', 'UNITARIO', 'IMPORTE'] as $i => $hd) $pdf->Cell($w[$i + 2], 5, $hd, 0, 0, 'R');
        $pdf->Ln();
        $pdf->SetDrawColor(...$ink); $pdf->Line($L, $pdf->GetY(), $R, $pdf->GetY());
    };
    $head();
    foreach ($items as $n => $it) {
        $cur = item_currency($it, $q);
        $imp = $it['qty'] * $it['unit_price'] * (1 - $it['discount_pct'] / 100);
        $pdf->SetFont('Helvetica', 'B', 9.5);
        $need = ceil($pdf->GetStringWidth(pdf_txt($it['description'])) / ($w[1] - 2)) * 5 + ($it['detail'] ? ceil($pdf->GetStringWidth(pdf_txt($it['detail'])) * 0.85 / ($w[1] - 2)) * 4.2 : 0) + 8;
        if ($pdf->GetY() + $need > 297 - 26) { $pdf->AddPage(); $head(); }
        $y0 = $pdf->GetY() + 3.5;
        $pdf->SetXY($L, $y0 - 0.6); $pdf->SetFont('Helvetica', '', 13); $pdf->SetTextColor(...$green);
        $pdf->Cell($w[0], 6, str_pad((string)($n + 1), 2, '0', STR_PAD_LEFT), 0, 0, 'L');
        $pdf->SetXY($L + $w[0], $y0); $pdf->SetFont('Helvetica', 'B', 9.5); $pdf->SetTextColor(...$ink);
        $pdf->MultiCell($w[1] - 2, 5, pdf_txt($it['description']), 0, 'L');
        if ($it['detail']) { $pdf->SetX($L + $w[0]); $pdf->SetFont('Helvetica', '', 8); $pdf->SetTextColor(...$soft); $pdf->MultiCell($w[1] - 2, 4.2, pdf_txt($it['detail']), 0, 'L'); }
        $yEnd = $pdf->GetY();
        $pdf->SetXY($L + $w[0] + $w[1], $y0); $pdf->SetFont('Helvetica', '', 9.5); $pdf->SetTextColor(...$txt);
        $pdf->Cell($w[2], 5, pdf_txt(num($it['qty']) . ' ' . (UNITS[$it['unit']] ?? $it['unit'])), 0, 0, 'R');
        $pdf->Cell($w[3], 5, pdf_txt(money($it['unit_price'], $cur) . ((float)$it['discount_pct'] ? '  -' . num($it['discount_pct']) . '%' : '')), 0, 0, 'R');
        $pdf->SetFont('Helvetica', 'B', 9.5); $pdf->SetTextColor(...$ink);
        $pdf->Cell($w[4], 5, pdf_txt(money($imp, $cur)), 0, 0, 'R');
        $pdf->SetY(max($yEnd, $y0 + 6) + 3);
        $pdf->SetDrawColor(235, 233, 227); $pdf->Line($L, $pdf->GetY(), $R, $pdf->GetY());
    }

    // Cierre: condiciones a la izquierda, totales a la derecha
    $rows = [];
    foreach ($sums as $c => $t) {
        $in = $multi ? ($c === 'USD' ? ' en dólares' : ' en pesos') : '';
        $rows[] = ['Subtotal' . $in, money($t['sub'], $c), false];
        if ((float)$q['discount_pct']) $rows[] = ['Bonificación ' . num($q['discount_pct']) . '%', '-' . money($t['disc'], $c), false];
        if ((float)$q['tax_pct']) $rows[] = ['IVA ' . num($q['tax_pct']) . '%', money($t['tax'], $c), false];
        $rows[] = ['Total' . $in, money($t['total'], $c), true];
    }
    $boxH = array_sum(array_map(fn($r) => $r[2] ? 12 : 7.5, $rows));
    if ($pdf->GetY() + $boxH + 12 > 297 - 26) $pdf->AddPage();
    $yC = $pdf->GetY() + 8; $bx = 130; $bw = $R - $bx;
    $pdf->SetDrawColor(...$line); $pdf->Rect($bx, $yC, $bw, $boxH);
    $yy = $yC;
    foreach ($rows as [$l, $v, $isTotal]) {
        if ($isTotal) {
            $pdf->SetFillColor(...$graf); $pdf->Rect($bx, $yy, $bw, 12, 'F');
            $pdf->SetXY($bx + 4, $yy + 3.8); $pdf->SetFont('Helvetica', '', $multi ? 6 : 6.8); $pdf->SetTextColor(200, 206, 201); $pdf->Cell(20, 4.5, pdf_txt(mb_strtoupper($l)));
            $pdf->SetXY($bx + 20, $yy + 2.8); $pdf->SetFont('Helvetica', '', $multi ? 12 : 14); $pdf->SetTextColor(255, 255, 255); $pdf->Cell($bw - 24, 6.5, pdf_txt($v), 0, 0, 'R');
            $yy += 12;
            continue;
        }
        $pdf->SetXY($bx + 4, $yy + 1.5); $pdf->SetFont('Helvetica', '', 9); $pdf->SetTextColor(...$txt);
        $pdf->Cell($bw / 2 - 4, 4.5, pdf_txt($l)); $pdf->Cell($bw / 2 - 4, 4.5, pdf_txt($v), 0, 0, 'R');
        $yy += 7.5; $pdf->SetDrawColor(235, 233, 227); $pdf->Line($bx, $yy, $R, $yy);
    }
    $endBox = $yy;
    if ($q['conditions']) {
        $pdf->SetXY($L, $yC);
        $pdf->SetFont('Helvetica', '', 6.5); $pdf->SetTextColor(...$soft);
        $pdf->Cell(100, 4, 'CONDICIONES', 0, 2);
        $pdf->Ln(1);
        $pdf->SetFont('Helvetica', '', 8.3); $pdf->SetTextColor(...$txt);
        $pdf->MultiCell(102, 4.3, pdf_txt($q['conditions']), 0, 'L');
    }
    $pdf->SetY(max($pdf->GetY(), $endBox) + 10);

    // Garantías
    if ($pdf->GetY() > 297 - 50) $pdf->AddPage();
    $yG = $pdf->GetY();
    $pdf->SetDrawColor(...$line); $pdf->Line($L, $yG, $R, $yG); $pdf->Line($L, $yG + 15, $R, $yG + 15);
    $g = [['Garantía de 10 años', 'en la colocación de Primer Piso'], ['Llave en mano', 'elegís, medimos y colocamos'], ['Showroom', $E['direccion'] . ', ' . explode(',', $E['barrio'])[0]]];
    foreach ($g as $i => [$b, $sm]) {
        $gx = $L + $i * ($W / 3);
        if ($i) $pdf->Line($gx, $yG, $gx, $yG + 15);
        $pdf->SetXY($gx + ($i ? 4 : 0), $yG + 3); $pdf->SetFont('Helvetica', 'B', 9); $pdf->SetTextColor(...$ink); $pdf->Cell($W / 3 - 6, 4.5, pdf_txt($b), 0, 2);
        $pdf->SetFont('Helvetica', '', 7.8); $pdf->SetTextColor(...$soft); $pdf->Cell($W / 3 - 6, 4, pdf_txt($sm), 0, 2);
    }
    $pdf->SetY($yG + 22);
    $pdf->SetFont('Helvetica', '', 8); $pdf->SetTextColor(...$soft);
    $pdf->MultiCell($W, 4.3, pdf_txt('Podés ver y aceptar esta propuesta online en ' . quote_public_url($q)), 0, 'L');
    return $pdf->Output('S');
}

function quote_pdf_send(array $q): never
{
    $data = quote_pdf($q);
    $name = 'Presupuesto-' . preg_replace('/[^A-Za-z0-9-]+/', '-', $q['number']) . '-Primer-Piso.pdf';
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . strlen($data));
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex');
    echo $data;
    exit;
}
