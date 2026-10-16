
<?php
require('../pdf/fpdf.php');

class PDF extends FPDF
{
    function Header()
    {
        require("../bd/usere.php");
        // $this->Image('../images/capucla1.jpg', 10, 5, 40);
        // $this->SetFont('Arial', 'B', 16);
        // $this->Cell(0, 10, utf8_decode('CAJA DE AHORRO DE '), 0, 0, 'C');
        // $this->Ln(7);
        // $this->Cell(0, 10, utf8_decode('PROFESORES DE LA UCLA '), 0, 0, 'C');
        // $this->Ln(10);
        // date_default_timezone_set("America/Caracas");
        // $tDate = date('d-m-y, g:i a');
        // setlocale(LC_ALL, 'es_ES.UTF-8');
        // $this->SetFont('Arial', 'B', 8);
        // $this->Cell(0, 10, 'FECHA Y HORA: ' . $tDate, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        // $this->Ln(5);
        // $this->Cell(0, 10, utf8_decode('DIRECCIÓN: CARRERA 23 ENTRE CALLES 23 y 24.'), 0, 0, 'C');
        // $this->Ln(5);
        // $this->Cell(0, 10, utf8_decode('EDIFICIO «PROF. JUSTINA GUERRA DE CORDERO'), 0, 0, 'C');
        // $this->Ln(5);
        // $this->Cell(0, 10, utf8_decode('BARQUISIMETO 3001. ESTADO LARA'), 0, 0, 'C');
        $this->Ln(5);
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(60);
        $this->setTextColor(0, 0, 255);
        $this->Cell(70, 10, utf8_decode('Reporte de préstamos y ahorros por cobrar'), 0, 0, 'C');
        $this->Ln(10);
        $this->Cell(200, 10, utf8_decode('(Entre 501 Bs. y 1000 Bs.)'), 0, 0, 'C');
        $this->Ln(20);
        $this->setTextColor(0, 0, 0);
        $this->setFillColor(220.220, 220);
        $this->SetFont('Arial', 'B', 10);
        $this->SetX(50);
        $this->Cell(30, 15, utf8_decode('Número'), 1, 0, 'C', 1);
        $this->Cell(30, 15, utf8_decode('Cédula'), 1, 0, 'C', 1);
        $this->Cell(30, 15, utf8_decode('Deuda'), 1, 0, 'C', 1);
        $this->Cell(30, 15, utf8_decode('Teléfono celular'), 1, 0, 'C', 1);
        // $this->Cell(20, 15, utf8_decode('Observación'), 1, 0, 'C', 1);
        $this->setFillColor(127, 255, 0);
        $this->Ln(); // Move to the next line after the table header
    }

    function Footer()
    {
        $this->SetY(-15);
        $this->SetX(-30);
        $this->SetFont('Arial', 'I', 10);
        $this->Cell(0, 10, utf8_decode('Página ') . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$totalMonto1 = 0;
$fileCount = count($_FILES['userFiles']['name']);

for ($i = 0; $i < $fileCount; $i++) {
    $fileContents = file_get_contents($_FILES['userFiles']['tmp_name'][$i]);
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 10);

    $lines = explode("\n", $fileContents);
    
    $info_to_upload = array();
    $info_to_upload1 = array();
    $info_to_upload2 = [];
    $info_to_upload3 = [];
    $info_to_upload4 = array();

    $info = array();
    $info1 = array();
    $info2 = array();
    $firstDate = array();
    $info4 = array(); // Initialize array to store info
    $info5 = array();
    $namesUploaded = array();
    $ciUploaded = array();
    $tlf_habUploaded = array();
    $statusUploaded = array();
 $totalSpecificValues = 0; 
 $cantidades = array();
foreach ($lines as $key => $line) {
    $position = strpos($line, 'Cant/Total Afiliado:');
    $position2 = strpos($line, 'Cedula');
    $position3 = strpos($line, 'Telf Cel:');

    if ($position!== false) {
        $info = substr($line, $position + strlen('Cant/Total Afiliado:') + 3, 11);
        $info = preg_replace('/\s+/', ' ', $info);
        $info = trim($info);
        $info = preg_replace('/[^0-9.]/', '', $info);
    }
    if ($position3!== false) {
        $info3 = substr($line, $position3 + strlen('Telf Cel:'), 12);
        $info3 = preg_replace('/\s+/', ' ', $info3);
        $info3 = trim($info3);
    }
    if ($position2!== false) {
        $info2 = substr($line, $position2 + strlen('Cedula') + 1, 9);
        $info2 = preg_replace('/\s+/', ' ', $info2);
        $info2 = trim($info2);
        $info2 = preg_replace('/[^0-9]/', '', $info2);
        if (!empty($info2) && !in_array($info2, array_column($cantidades, 'ci'))) {
            $cantidades[] = array('ci' => $info2, 'deuda' => $info, 'telefono' => $info3);
        }
    }

}

$info_to_upload = array_values($cantidades);


    $info_to_upload_indices = [];
    foreach ($info_to_upload as $index => $value) {
        $info_to_upload_indices[] = $index;
    }

    usort($cantidades, function ($a, $b) {
        $aDeuda = floatval(str_replace(',', '', $a['deuda'])); // Remove commas for comparison
        $bDeuda = floatval(str_replace(',', '', $b['deuda'])); // Remove commas for comparison
    
        if ($aDeuda == $bDeuda) {
            return 0;
        }
        return ($aDeuda <= $bDeuda)? 1 : -1;
    });

    $info_to_upload_sorted = [];
    foreach ($info_to_upload_indices as $index) {
        $info_to_upload_sorted[] = $info_to_upload[$index];
    }
    $count = 1;
    for ($i = 0; $i < count($cantidades); $i++) {
        $cedula = $cantidades[$i]['ci'];
        $deuda = $cantidades[$i]['deuda'];
        $telefono = $cantidades[$i]['telefono'];
    
        if (floatval(str_replace(',', '', $deuda)) > 500 and floatval(str_replace(',', '', $deuda)) <1001) {
            $pdf->SetX(50);
    
            $pdf->Cell(30, 10, $count, 1, 0, 'C');
            $pdf->Cell(30, 10, $cedula, 1, 0, 'C');
            $pdf->Cell(30, 10, $deuda. ' Bs.', 1, 0, 'C');
            $pdf->Cell(30, 10, $telefono, 1, 0, 'C');
            // $pdf->Cell(20, 10, '', 1, 0, 'C');
            $pdf->Ln();
            $totalSpecificValues += floatval(str_replace(',', '', $deuda));
            $count++;
        }
    }

    $pdf->SetFont('Arial', 'B', 10);
}

$pdf->Cell(190, 20, utf8_decode('Total de monto prestado: ' . $totalSpecificValues . ' ' . 'Bs.'), 0, 1, 'C');

$pdf->Output();
?>