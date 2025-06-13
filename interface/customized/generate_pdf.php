<?php
$ignoreAuth = true;
require_once(__DIR__ . "/../globals.php");
use Mpdf\Mpdf;
$mpdf = new Mpdf();
$htmlContent = $_POST['content'];
$mpdf->WriteHTML($htmlContent);
$mpdf->Output('Patient Receipt.pdf', 'D'); // 'D' for download
exit;
?>