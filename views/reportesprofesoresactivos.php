
<?php
require('../pdf/fpdf.php');


class PDF extends FPDF
{

    // Cabecera de página
    function Header()
    {
        require("../bd/usere.php");
        $this->Image('../images/capucla1.jpg', 10, 5, 40);
        // $this->SetFont('Arial','B',16);
        // $this->Cell(0,10,utf8_decode('CAJA DE AHORRO DE '),0,0,'C');
        // $this->Ln(7);
        // $this->Cell(0,10,utf8_decode('PROFESORES DE LA UCLA '),0,0,'C');
        // $this->Ln(10);
        // date_default_timezone_set("America/Caracas");
        // $tDate=date('d-m-y, g:i a');
        // setlocale(LC_ALL, 'es_ES.UTF-8');
        // $this->SetFont('Arial','B',8);
        // $this->Cell(0, 10, 'FECHA Y HORA: '.$tDate, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        // $this->Ln(5);
        // $this->Cell(0,10,utf8_decode('DIRECCIÓN: CARRERA 23 ENTRE CALLES 23 y 24.'),0,0,'C');
        // $this->Ln(5);
        // $this->Cell(0,10,utf8_decode('EDIFICIO «PROF. JUSTINA GUERRA DE CORDERO'),0,0,'C');
        // $this->Ln(5);
        // $this->Cell(0,10,utf8_decode('BARQUISIMETO 3001. ESTADO LARA'),0,0,'C');
        $this->Ln(15);
        // Arial bold 15
        $this->SetFont('Arial', 'B', 16);
        $this->Ln(10);
        // Movernos a la derecha
        $this->Cell(60);
        $this->setTextColor(0, 0, 255);
        // Título
        $this->Cell(70, 10, utf8_decode('  Reporte de profesores en 2023 '), 0, 0, 'C');
        $this->Ln(20);

        // Salto de línea
        // Salto de línea
        $this->setTextColor(0, 0, 0);
        $this->setFillColor(220.220, 220);
        $this->SetFont('Arial', 'B', 7);
        $this->SetX(70);
        $this->Cell(30, 15, utf8_decode('Status'), 1, 0, 'C', 1);
        $this->Cell(40, 15, utf8_decode('Número'), 1, 1, 'C', 1);
        //$this->Cell(50,15,'Apellidos',1,0,'C',1);
        //$this->Cell(50,15,'Nombres',1,1,'C',1);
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

require("../bd/usere.php");

$sqlTrabajadores = "SELECT a.* 
FROM AFILIADOS a
WHERE a.FECHA_ING <= '2024-01-01'
AND a.ESTATUS = '1'
ORDER BY a.id_afiliado ASC;";
$query = mysqli_query($con, $sqlTrabajadores);
$totalRegistros = mysqli_num_rows($query);
$sqlTrabajadores1 = "SELECT a.* 
FROM AFILIADOS a
WHERE a.FECHA_ING <= '2024-01-01'
AND a.ESTATUS != '1'
ORDER BY a.id_afiliado ASC;";
$query1 = mysqli_query($con, $sqlTrabajadores1);
$totalRegistros1 = mysqli_num_rows($query1);
$totalRegistros2 = $totalRegistros + $totalRegistros;
$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 7);

$pdf->SetX(70);
$pdf->Cell(30, 15, 'Socios Activos', 1, 0, 'C', 0);
$pdf->Cell(40, 15, $totalRegistros, 1, 1, 'C', 0);  // Changed the last parameter to 1 to move to the next line

$pdf->Cell(60, 15, '', 0, 0, 'C', 0);
$pdf->Cell(30, 15, 'Otros socios', 1, 0, 'C', 0);  // Moved to the next line by changing the last parameter to 0
$pdf->Cell(40, 15, $totalRegistros1, 1, 1, 'C', 0);  // Empty cell to align with the first column

$pdf->Cell(60, 15, '', 0, 0, 'C', 0);  // Changed the last parameter to 1 to move to the next line
$pdf->Cell(30, 15, 'Total de socios', 1, 0, 'C', 0);  // Moved to the next line by changing the last parameter to 0
$pdf->Cell(40, 15, $totalRegistros2, 1, 1, 'C', 0);
// Agregar el contador en una celda


$pdf->SetFont('Arial', 'B', 10);
//$pdf->Cell(190, 20, utf8_decode('Costo Total: ' . $totalCost . ' '.'$'), 0, 1, 'C');

$pdf->Output();
