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
    $cur = $q['currency'];
    $disc = (float)$q['subtotal'] * (float)$q['discount_pct'] / 100;
    $net = (float)$q['subtotal'] - $disc;
    $tax = $net * (float)$q['tax_pct'] / 100;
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

    $ink = [31, 38, 32]; $soft = [123, 132, 126]; $green = [102, 167, 64]; $line = [217, 214, 206];
    // Encabezado
    $pdf->Image(ROOT . '/assets/img/logo.png', 18, 16, 52);
    $pdf->SetXY(110, 15);
    $pdf->SetFont('Helvetica', '', 8); $pdf->SetTextColor(...$soft);
    $pdf->Cell(82, 4, 'PRESUPUESTO', 0, 2, 'R');
    $pdf->SetFont('Helvetica', 'B', 15); $pdf->SetTextColor(...$ink);
    $pdf->Cell(82, 8, pdf_txt($q['number']), 0, 2, 'R');
    $pdf->SetFont('Helvetica', '', 8.5); $pdf->SetTextColor(...$soft);
    $pdf->Cell(82, 4.5, pdf_txt('Emitido ' . fecha($q['issue_date']) . ($q['valid_until'] ? '  ·  Válido hasta ' . fecha($q['valid_until']) : '')), 0, 2, 'R');
    $pdf->SetDrawColor(...$green); $pdf->SetLineWidth(0.6);
    $pdf->Line(18, 38, 192, 38);
    $pdf->SetLineWidth(0.2);

    // Cliente y obra
    $pdf->SetXY(18, 45);
    $y = 45;
    $col = function (float $x, string $label, array $lines) use ($pdf, $y, $soft, $ink) {
        $pdf->SetXY($x, $y);
        $pdf->SetFont('Helvetica', '', 7.5); $pdf->SetTextColor(...$soft);
        $pdf->Cell(80, 4, pdf_txt(mb_strtoupper($label)), 0, 2);
        foreach ($lines as $i => $l) {
            if ($l === '' || $l === null) continue;
            $pdf->SetFont('Helvetica', $i === 0 ? 'B' : '', $i === 0 ? 10.5 : 9); $pdf->SetTextColor(...($i === 0 ? $ink : [69, 80, 74]));
            $pdf->SetX($x); $pdf->MultiCell(82, $i === 0 ? 5.5 : 4.6, pdf_txt($l), 0, 'L');
        }
        return $pdf->GetY();
    };
    $y1 = $col(18, 'Cliente', [preg_replace('/\s*\(prueba\)\s*$/i', '', $client['name'] ?? ''), $client['company'] ?? '', $client['email'] ?? '', $client['phone'] ?? '']);
    $y2 = $q['work_address'] ? $col(110, 'Obra', [$q['work_address']]) : $y;
    $pdf->SetY(max($y1, $y2) + 8);

    // Título e introducción
    $pdf->SetFont('Helvetica', '', 15); $pdf->SetTextColor(...$ink);
    $pdf->MultiCell(174, 7, pdf_txt($q['title']), 0, 'L');
    if ($q['intro']) { $pdf->Ln(2); $pdf->SetFont('Helvetica', '', 9.5); $pdf->SetTextColor(69, 80, 74); $pdf->MultiCell(174, 5, pdf_txt($q['intro']), 0, 'L'); }
    $pdf->Ln(6);

    // Ítems
    $w = [82, 22, 28, 14, 28];
    $head = function () use ($pdf, $w, $soft, $ink) {
        $pdf->SetFont('Helvetica', '', 7.5); $pdf->SetTextColor(...$soft);
        foreach (['ÍTEM', 'CANTIDAD', 'UNITARIO', 'DESC.', 'IMPORTE'] as $i => $h) $pdf->Cell($w[$i], 6, pdf_txt($h), 0, 0, $i ? 'R' : 'L');
        $pdf->Ln();
        $pdf->SetDrawColor(...$ink); $pdf->Line(18, $pdf->GetY(), 192, $pdf->GetY());
        $pdf->Ln(1);
    };
    $head();
    foreach ($items as $it) {
        $imp = $it['qty'] * $it['unit_price'] * (1 - $it['discount_pct'] / 100);
        $pdf->SetFont('Helvetica', 'B', 9.5);
        $descH = max(1, ceil($pdf->GetStringWidth(pdf_txt($it['description'])) / ($w[0] - 2))) * 5 + ($it['detail'] ? ceil($pdf->GetStringWidth(pdf_txt($it['detail'])) * 0.85 / ($w[0] - 2)) * 4.2 : 0) + 5;
        if ($pdf->GetY() + $descH > 297 - 26) { $pdf->AddPage(); $head(); }
        $y0 = $pdf->GetY() + 2;
        $pdf->SetXY(18, $y0); $pdf->SetTextColor(...$ink);
        $pdf->MultiCell($w[0] - 2, 5, pdf_txt($it['description']), 0, 'L');
        if ($it['detail']) { $pdf->SetX(18); $pdf->SetFont('Helvetica', '', 8); $pdf->SetTextColor(...$soft); $pdf->MultiCell($w[0] - 2, 4.2, pdf_txt($it['detail']), 0, 'L'); }
        $yEnd = $pdf->GetY();
        $pdf->SetXY(18 + $w[0], $y0); $pdf->SetFont('Helvetica', '', 9.5); $pdf->SetTextColor(69, 80, 74);
        $pdf->Cell($w[1], 5, pdf_txt(num($it['qty']) . ' ' . (UNITS[$it['unit']] ?? $it['unit'])), 0, 0, 'R');
        $pdf->Cell($w[2], 5, pdf_txt(money($it['unit_price'], $cur)), 0, 0, 'R');
        $pdf->Cell($w[3], 5, pdf_txt((float)$it['discount_pct'] ? num($it['discount_pct']) . '%' : '-'), 0, 0, 'R');
        $pdf->SetTextColor(...$ink); $pdf->SetFont('Helvetica', 'B', 9.5);
        $pdf->Cell($w[4], 5, pdf_txt(money($imp, $cur)), 0, 0, 'R');
        $pdf->SetY($yEnd + 2.5);
        $pdf->SetDrawColor(...$line); $pdf->Line(18, $pdf->GetY(), 192, $pdf->GetY());
    }

    // Totales
    if ($pdf->GetY() > 297 - 70) $pdf->AddPage();
    $pdf->Ln(4);
    $tot = function (string $l, string $v, bool $big = false) use ($pdf, $ink, $soft) {
        $pdf->SetX(110);
        $pdf->SetFont('Helvetica', $big ? 'B' : '', $big ? 12 : 9.5); $pdf->SetTextColor(...($big ? $ink : [69, 80, 74]));
        $pdf->Cell(44, $big ? 8 : 6, pdf_txt($l), 0, 0, 'L');
        $pdf->Cell(38, $big ? 8 : 6, pdf_txt($v), 0, 1, 'R');
    };
    $tot('Subtotal', money($q['subtotal'], $cur));
    if ((float)$q['discount_pct']) $tot('Bonificación ' . num($q['discount_pct']) . '%', '-' . money($disc, $cur));
    if ((float)$q['tax_pct']) $tot('IVA ' . num($q['tax_pct']) . '%', money($tax, $cur));
    $pdf->SetDrawColor(...$ink); $pdf->Line(110, $pdf->GetY() + 1, 192, $pdf->GetY() + 1); $pdf->Ln(2);
    $tot('Total', money($q['total'], $cur), true);

    // Condiciones
    if ($q['conditions']) {
        $pdf->Ln(8);
        if ($pdf->GetY() > 297 - 50) $pdf->AddPage();
        $pdf->SetFont('Helvetica', '', 7.5); $pdf->SetTextColor(...$soft);
        $pdf->Cell(174, 5, 'CONDICIONES', 0, 1);
        $pdf->SetFont('Helvetica', '', 8.8); $pdf->SetTextColor(69, 80, 74);
        $pdf->MultiCell(174, 4.6, pdf_txt($q['conditions']), 0, 'L');
    }
    $pdf->Ln(6);
    $pdf->SetFont('Helvetica', '', 8.5); $pdf->SetTextColor(...$soft);
    $pdf->MultiCell(174, 4.6, pdf_txt('Podés ver y aceptar este presupuesto online en ' . quote_public_url($q)), 0, 'L');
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
