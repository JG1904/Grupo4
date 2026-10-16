
<?php
require('../pdf/fpdf.php');


class PDF extends FPDF
{
    
// Cabecera de página
function Header()
{
    require ("../bd/usere.php");
$sqlTrabajadores = ("SELECT * FROM AFILIADOS WHERE FECHA_FALLECIDO != '0' ORDER BY id_afiliado ASC");
$query = mysqli_query($con, $sqlTrabajadores);

    $this->Image('../images/capucla1.jpg',10,5,40);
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
    $this->Ln(28);
    // Arial bold 15
    $this->SetFont('Arial','B',16);
    // Movernos a la derecha
    $this->Cell(60);
    $this->setTextColor(0,0,255);
    // Título
    $this->Cell(70,10,utf8_decode('Reporte de profesores fallecidos después de 2022: '),0,0,'C');
    $this->Ln(20);

    // Salto de línea
    // Salto de línea
    $this->setTextColor(0,0,0);
    $this->setFillColor(220.220,220); 
    $this->SetFont('Arial','B',7);
    $this->SetX(30);
    $this->Cell(20, 15, utf8_decode('Número'), 1, 0, 'C', 1);
    $this->Cell(40,15,utf8_decode('Cédula'),1,0,'C',1);
    $this->Cell(50,15,'Apellidos',1,0,'C',1);
    $this->Cell(50,15,'Nombres',1,1,'C',1);
    $this->setFillColor(127,255,0); 

}


// Pie de página
function Footer()
{
    // Posición: a 1,5 cm del final
    $this->SetY(-15);
    $this->SetX(-30);
    // Arial italic 8
    $this->SetFont('Arial','I',10);
    // Número de página
    $this->Cell(0,10,utf8_decode('Página ') .$this->PageNo().'/{nb}',0,0,'C');
}
}

require ("../bd/usere.php");

$sqlTrabajadores = ("SELECT * FROM AFILIADOS WHERE FECHA_FALLECIDO != '0' AND FECHA_RET> '2022-12-31'ORDER BY id_afiliado ASC");
$query = mysqli_query($con, $sqlTrabajadores);
$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial','B',7);
$contador = 0;

$contador = 0; // Inicializar el contador antes del bucle

while ($row = $query->fetch_assoc()) {
    $contador++; // Incrementar el contador por cada persona presente

    $pdf->SetX(30);
    $pdf->Cell(20, 15, $contador, 1, 0, 'C', 0);
    $pdf->Cell(40, 15, utf8_decode($row['CI']), 1, 0, 'C', 0);
    $pdf->Cell(50, 15, utf8_decode($row['APELLIDOS']), 1, 0, 'C', 0);
    $pdf->Cell(50, 15, utf8_decode($row['NOMBRES']), 1, 1, 'C', 0);
    
    // Agregar el contador en una celda
    
}
$pdf->SetFont('Arial','B',10);
//$pdf->Cell(190, 20, utf8_decode('Costo Total: ' . $totalCost . ' '.'$'), 0, 1, 'C');

	$pdf->Output();