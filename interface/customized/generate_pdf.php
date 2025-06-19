<?php
$ignoreAuth = true;
require_once(__DIR__ . "/../globals.php");
use Mpdf\Mpdf;
$config_mpdf = array(
    'tempDir' => $GLOBALS['MPDF_WRITE_DIR'],
    'mode' => $GLOBALS['pdf_language'],
    'format' => $GLOBALS['pdf_size'],
    'margin_left' => $GLOBALS['pdf_left_margin'],
    'margin_right' => $GLOBALS['pdf_right_margin'],
    'margin_top' => $GLOBALS['pdf_top_margin'] * 2,
    'margin_bottom' => $GLOBALS['pdf_bottom_margin'] * 2,
    'margin_header' => $GLOBALS['pdf_top_margin'],
    'margin_footer' => $GLOBALS['pdf_bottom_margin'],
    'orientation' => $GLOBALS['pdf_layout'],
    'shrink_tables_to_fit' => 1,
    'use_kwt' => true,
    'autoScriptToLang' => true,
    'keep_table_proportions' => true
);

$mpdf = new Mpdf($config_mpdf);
$htmlContent = $_POST['content'];
$mpdf->WriteHTML($htmlContent);
$mpdf->Output('Patient Receipt.pdf', 'D'); // 'D' for download
exit;
?>