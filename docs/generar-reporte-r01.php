<?php
declare(strict_types=1);

function pdfEscape(string $text): string
{
    return str_replace(['\\','(',')'], ['\\\\','\\(','\\)'], $text);
}

$lines = [
    'Reporte R01 - PREVERIX',
    'Minera Las Bambas - Peru - Mineria',
    'Este PDF debe regenerarse despues de aceptar el plan real.',
    'El plan no garantiza una solicitud de cotizacion.',
];
$stream = "BT\n/F1 14 Tf\n72 740 Td\n";
foreach ($lines as $index => $line) {
    if ($index > 0) $stream .= "0 -28 Td\n";
    $stream .= '(' . pdfEscape($line) . ") Tj\n";
}
$stream .= "ET\n";
$objects = [
    "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
    "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
    "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n",
    "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
    "5 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream\nendobj\n",
];
$pdf = "%PDF-1.4\n";
$offsets = [0];
foreach ($objects as $object) {
    $offsets[] = strlen($pdf);
    $pdf .= $object;
}
$xref = strlen($pdf);
$pdf .= "xref\n0 6\n0000000000 65535 f \n";
foreach (array_slice($offsets,1) as $offset) $pdf .= sprintf("%010d 00000 n \n",$offset);
$pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
file_put_contents(__DIR__ . '/reporte-r01.pdf', $pdf);
