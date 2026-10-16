<?php
require('../pdf/fpdf.php'); // Asegúrate de que la ruta sea correcta

class PDF extends FPDF
{

    // Cabecera de página
    function Header()
    {


        $this->Image('../images/capucla1.jpg', 10, 5, 40);
        $this->SetFont('Arial', 'B', 16);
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
        $this->Ln(30);
        // Arial bold 15
        $this->SetFont('Arial', 'B', 16);
        // Movernos a la derecha
        $this->Cell(60);
        $this->setTextColor(0, 0, 255);
        // Título
        $this->Cell(70, 10, utf8_decode('Cálculo de Préstamos: '), 0, 0, 'C');
        $this->Ln(10);

        $this->setTextColor(0, 0, 0);
        $this->setFillColor(220.220, 220);




        $this->setFillColor(127, 255, 0);
    }


    // Pie de página
    function Footer()
    {
        // Posición: a 1,5 cm del final
        $this->SetY(-15);
        $this->SetX(-30);
        // Arial italic 8
        $this->SetFont('Arial', 'I', 10);
        // Número de página
        $this->Cell(0, 10, utf8_decode('Página ') . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}


$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 7);
$totalCost = 0;
$data = json_decode(file_get_contents('php://input'), true);
$monto = $data['monto'];
$interes1 = $data['interes'];
$cuotas = $data['cuotas'];
$resultado = $data['resultado'];
$resultado1 = $data['resultado1'];
$resultado2 = explode("\n", $data['resultado2']);
$resultado3 = $data['resultado3'];
$resultado4 = $data['resultado4'];
$resultado5 = $data['resultado5'];
$resultado6 = $data['resultado6'];
$resultado7 = $data['resultado7'];
$resultado8 = $data['resultado8'];
$pdf->SetFont('Arial', 'B', 12);


$pdf->Cell(0, 10, utf8_decode('Monto del préstamo: ' . $monto . ' ' . 'Bs.'), 0, 1, 'L');
$pdf->SetX($pdf->GetX()); // Set X position to the current position
$pdf->Cell(0, 10, utf8_decode($resultado6), 0, 1, 'L');
$pdf->Cell(0, 10, utf8_decode($resultado7), 0, 1, 'L');
// Set the table header font and style
$columnWidth = 30;
$lineHeight = 6;
$pdf->SetFont('Arial', 'B', 8);
$pdf->SetX(15);
// Add the table header
//$pdf->Cell($columnWidth, $lineHeight, utf8_decode('Monto del préstamo'), 1, 0, 'C');
//$pdf->Cell($columnWidth, $lineHeight, 'Mes', 1, 0, 'C');
$pdf->Cell($columnWidth, $lineHeight, utf8_decode('Cuota mensual'), 1, 0, 'C');
$pdf->Cell($columnWidth, $lineHeight, utf8_decode('Interés'), 1, 0, 'C');
$pdf->Cell($columnWidth, $lineHeight, utf8_decode('Comisión Bancaria'), 1, 0, 'C');
$pdf->Cell($columnWidth, $lineHeight, utf8_decode('Comisión CAPUCLA'), 1, 0, 'C');
$pdf->Cell($columnWidth, $lineHeight, 'Capital', 1, 0, 'C');
$pdf->Cell($columnWidth, $lineHeight, 'Saldo', 1, 0, 'C');
$pdf->Ln();
$totalCapital = 0;
$totalInteres = 0;
$totalInteresBancario = 0;
$totalSaldo = 0;
// Add the table data
for ($i = 0; $i < count($resultado2); $i++) {

    $data = explode(' ', $resultado2[$i]);
    $data1 = explode(' ', $resultado);
    $cuotaindex = array_search('mensual:', $data1);
    $mes = $i + 1;  // Obtener el número de mes  // Obtener el interés
    $interesIndex = array_search('Interés', $data);
    $interesbancarioIndex = array_search('Interés-Bancario', $data);
    $interescapuclaIndex = array_search('Comisión-CAPUCLA', $data);
    $capitalIndex = array_search('Capital', $data);
    $saldoIndex = array_search('Saldo', $data);
    $interes = isset($data[$interesIndex + 1]) ? $data[$interesIndex + 1] : '';
    $interesBancario = isset($data[$interesbancarioIndex + 1]) ? $data[$interesbancarioIndex + 1] : '';   // Obtener el interés bancario
    $capital = isset($data[$capitalIndex + 1]) ? $data[$capitalIndex + 1] : '';
    $totalCapital += $capital;  // Obtener el capital
    $saldo = isset($data[$saldoIndex + 1]) ? $data[$saldoIndex + 1] : '';  // Obtener el saldo
    $cuota = isset($data1[$cuotaindex + 1]) ? $data1[$cuotaindex + 1] : '';
    $interescapucla = isset($data[$interescapuclaIndex + 1]) ? $data[$interescapuclaIndex + 1] : '';
    // Imprimir los datos en el PDF con el formato corregido
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetX(15);

    //$pdf->Cell($columnWidth, $lineHeight, $monto . " " . "Bs.", 1, 0, 'C'); 
    $pdf->Cell($columnWidth, $lineHeight, $cuota . " " . "Bs.", 1, 0, 'C');
    $pdf->Cell($columnWidth, $lineHeight, $interes . " " . "Bs.", 1, 0, 'R');
    $pdf->Cell($columnWidth, $lineHeight, $interesBancario . " " . "Bs.", 1, 0, 'R');
    $pdf->Cell($columnWidth, $lineHeight, $interescapucla . " " . "Bs.", 1, 0, 'R');
    //$pdf->Cell($columnWidth, $lineHeight, $mes, 1, 0, 'C');
    $pdf->Cell($columnWidth, $lineHeight, $capital . " " . "Bs.", 1, 0, 'R');
    $pdf->Cell($columnWidth, $lineHeight, $saldo . " " . "Bs.", 1, 0, 'R');
    
    $pdf->Ln();
}

$pdf->Ln();

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 10, utf8_decode('Tasa de interés anual: ' . $interes1 . ' ' . '%'), 0, 1, 'L');
$pdf->Cell(0, 10, utf8_decode('Número de cuotas: ' . $cuotas), 0, 1, 'L');
//$pdf->Cell(0, 10, utf8_decode($resultado), 0, 1, 'C');
$pdf->Cell(0, 10, utf8_decode($resultado1), 0, 1, 'L');
$pdf->Cell(0, 10, utf8_decode($resultado3), 0, 1, 'L');
$pdf->Cell(0, 10, utf8_decode($resultado4), 0, 1, 'L');
$pdf->Cell(0, 10, utf8_decode($resultado5), 0, 1, 'L');

$pdf->Cell(0, 10, utf8_decode($resultado8), 0, 1, 'L');

$pdf->Output('I', 'prestamo.pdf'); // 'F' para guardar en un archivo
