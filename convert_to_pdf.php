<?php

require_once __DIR__ . '/vendor/autoload.php';

if (!isset($_POST['png_path'])) {
    die("PNG not found.");
}

$pngPath = $_POST['png_path'];
$pdfPath = __DIR__ . '/output/poster.pdf';

$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetMargins(0, 0, 0);
$pdf->SetAutoPageBreak(false, 0);

$pdf->AddPage();

// Fit the PNG to the page size OR 565x842 px converted
//$pdf->Image($pngPath, 0, 0, 210, 297, '', '', '', false, 300, '', false, false, 0);
$pdf->Image(__DIR__ . '/' . $pngPath, 0, 0, 210, 297);

// Save the file
$pdf->Output($pdfPath, 'F');

// Send to user
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="poster.pdf"');
readfile($pdfPath);

exit;

?>
