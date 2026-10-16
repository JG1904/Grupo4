<?php
require('../pdf/fpdf.php');

class PDF extends FPDF
{
    function Header()
    {
        require ("../bd/usere.php");
        $fechaInit = date("d-m-Y", strtotime($_POST['inicio']));
        $fechaFin  = date("d-m-Y", strtotime($_POST['final']));
        $this->Image('../images/capucla1.jpg', 10, 5, 40);
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, utf8_decode('CAJA DE AHORRO DE '), 0, 0, 'C');
        $this->Ln(7);
        $this->Cell(0, 10, utf8_decode('PROFESORES DE LA UCLA '), 0, 0, 'C');
        $this->Ln(10);
        date_default_timezone_set("America/Caracas");
        $tDate = date('d-m-y, g:i a');
        setlocale(LC_ALL, 'es_ES.UTF-8');
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(0, 10, 'FECHA Y HORA: ' . $tDate, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Ln(5);
        $this->Cell(0, 10, utf8_decode('DIRECCIÓN: CARRERA 23 ENTRE CALLES 23 y 24.'), 0, 0, 'C');
        $this->Ln(5);
        $this->Cell(0, 10, utf8_decode('EDIFICIO «PROF. JUSTINA GUERRA DE CORDERO'), 0, 0, 'C');
        $this->Ln(5);
        $this->Cell(0, 10, utf8_decode('BARQUISIMETO 3001. ESTADO LARA'), 0, 0, 'C');
        $this->Ln(15);
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(60);
        $this->setTextColor(0, 0, 255);
        $title = utf8_decode('Reporte de nóminas (Retenciones) ');
        
        $this->Cell(70, 10, $title, 0, 0, 'C');
        $this->Ln(10);

        $this->Cell(190,10,utf8_decode("Desde '$fechaInit' hasta '$fechaFin'"),0,0,'C');
        $this->Ln(20);
        $this->setTextColor(0, 0, 0);
        $this->setFillColor(220.220, 220);
        $this->SetFont('Arial', 'B', 6);
        $this->SetX(2);
        $this->Cell(20, 15, utf8_decode('Código de Caja'), 1, 0, 'C', 1);
        $this->Cell(15, 15, utf8_decode('RIF'), 1, 0, 'C', 1);
        $this->Cell(20, 15, utf8_decode('Cédula'), 1, 0, 'C', 1);
        $this->Cell(35, 15, utf8_decode('Cta Bancaria'), 1, 0, 'C', 1);
        $this->Cell(20, 15, utf8_decode('Monto prestado'), 1, 0, 'C', 1);
        $this->Cell(40, 15, utf8_decode('Condición'), 1, 0, 'C', 1);
        $this->Cell(55, 15, utf8_decode('Nombre de usuario'), 1, 0, 'C', 1);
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



require ("../bd/usere.php");
$fechaInit = date("d-m-Y", strtotime($_POST['inicio']));
$fechaFin  = date("d-m-Y", strtotime($_POST['final']));
$sqlTrabajadores = ("SELECT cedula,nombre,monto,codigo,rif,banco,cond,fecha from texto WHERE `fecha` BETWEEN '$fechaInit' AND '$fechaFin' ORDER BY fecha ASC");
$query = mysqli_query($con, $sqlTrabajadores);
$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial','B',6);
$totalMonto = 0;
$total =0;

while ($row=$query->fetch_assoc()) {
    $pdf->SetX(2);
    $pdf->Cell(20, 10, utf8_decode($row['codigo']), 1, 0, 'C'); // Add the first four characters to the cell
    $pdf->Cell(15, 10, utf8_decode($row['rif']), 1, 0, 'C');
    $pdf->Cell(20, 10, utf8_decode($row['cedula']), 1, 0, 'C'); // Add characters 15 to 22 of the line to the cell
    $pdf->Cell(35, 10, utf8_decode($row['banco']), 1, 0, 'C');
    $pdf->Cell(20, 10, utf8_decode($row['monto']) . ' ' . 'Bs.', 1, 0, 'C');
    $pdf->Cell(40, 10, utf8_decode($row['cond']), 1, 0, 'C');
    $pdf->Cell(55, 10, utf8_decode($row['nombre']), 1, 1, 'C');
    $totalMonto += $row['monto'];

} 

        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(190, 20, utf8_decode('Total de monto prestado: ' . $totalMonto . ' ' . 'Bs.'), 0, 1, 'C');
        $pdf->Ln();




$pdf->Output('documento.pdf', 'I');
?>

 