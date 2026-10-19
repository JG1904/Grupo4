
<?php
require('../pdf/fpdf.php');


class PDF extends FPDF
{
    
// Cabecera de página
function Header()
{
    require ("../bd/usere.php");
    $filtroservicio =($_POST['prueba']);
$sqlTrabajadores = ("SELECT patchpanel.id, patchpanel.motivo, patchpanel.serial1,patchpanel.marca, patchpanel.oficina,patchpanel.estado, patchpanel.costo, marcapatchpanel.marca, oficinas.nombre,estados.estado FROM patchpanel INNER JOIN  estados ON patchpanel.estado = estados.codigo_estado INNER JOIN  oficinas
ON patchpanel.oficina = oficinas.id INNER JOIN marcapatchpanel
ON patchpanel.marca = marcapatchpanel.id WHERE patchpanel.oficina = '$filtroservicio' ORDER BY patchpanel.oficina");
$query = mysqli_query($con, $sqlTrabajadores);

    $this->Image('../images/capucla1.jpg',10,5,40);
    $this->SetFont('Arial','B',16);
    $this->Cell(0,10,utf8_decode('CAJA DE AHORRO DE '),0,0,'C');
    $this->Ln(7);
    $this->Cell(0,10,utf8_decode('PROFESORES DE LA UCLA '),0,0,'C');
    $this->Ln(10);
    date_default_timezone_set("America/Caracas");
    $tDate=date('d-m-y, g:i a');
    setlocale(LC_ALL, 'es_ES.UTF-8');
    $this->SetFont('Arial','B',8);
    $this->Cell(0, 10, 'FECHA Y HORA: '.$tDate, 0, false, 'C', 0, '', 0, false, 'T', 'M');
    $this->Ln(5);
    $this->Cell(0,10,utf8_decode('DIRECCIÓN: CARRERA 23 ENTRE CALLES 23 y 24.'),0,0,'C');
    $this->Ln(5);
    $this->Cell(0,10,utf8_decode('EDIFICIO «PROF. JUSTINA GUERRA DE CORDERO'),0,0,'C');
    $this->Ln(5);
    $this->Cell(0,10,utf8_decode('BARQUISIMETO 3001. ESTADO LARA'),0,0,'C');
    $this->Ln(15);
    // Arial bold 15
    $this->SetFont('Arial','B',16);
    // Movernos a la derecha
    $this->Cell(60);
    $this->setTextColor(0,0,255);
    // Título
    $this->Cell(70,10,utf8_decode('Reporte de patch panels de acuerdo a su ubicación: '),0,0,'C');
    $this->Ln(10);

    while ($row=$query->fetch_assoc()) {
        $this->Cell(190,10,utf8_decode($row['nombre']),0,0,'C');
    } 
    // Salto de línea
    // Salto de línea
    $this->Ln(20);
    $this->setTextColor(0,0,0);
    $this->setFillColor(220.220,220); 
    $this->SetFont('Arial','B',7);
    $this->SetX(20);
    $this->Cell(40,15,utf8_decode('Marca'),1,0,'C',1);
    $this->Cell(50,15,'Operatividad',1,0,'C',1);
    $this->Cell(40,15,'Serial',1,0,'C',1);
    $this->Cell(40,15,utf8_decode('Costo en dólares ($)'),1,1,'C',1);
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
$filtroservicio =($_POST['prueba']);
$sqlTrabajadores = ("SELECT patchpanel.id, patchpanel.motivo, patchpanel.serial1,patchpanel.marca, patchpanel.oficina,patchpanel.estado, patchpanel.costo, marcapatchpanel.marca, oficinas.nombre,estados.estado FROM patchpanel INNER JOIN  estados ON patchpanel.estado = estados.codigo_estado INNER JOIN  oficinas
ON patchpanel.oficina = oficinas.id INNER JOIN marcapatchpanel
ON patchpanel.marca = marcapatchpanel.id WHERE patchpanel.oficina = '$filtroservicio' ORDER BY patchpanel.oficina");
$query = mysqli_query($con, $sqlTrabajadores);
$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial','B',7);
$totalCost =0;

while ($row=$query->fetch_assoc()) {
    $pdf->SetX(20);
    $pdf->Cell(40,15,utf8_decode($row['marca']),1,0,'C',0);
    if ($row['estado'] == "Inactivo") {
        $pdf->Cell(50, 15, utf8_decode($row['estado'] . ' (' . $row['motivo'] . ')'), 1, 0, 'C', 0);
    } else {
        $pdf->Cell(50, 15, utf8_decode($row['estado']), 1, 0, 'C', 0);
    }
    $pdf->Cell(40,15,utf8_decode($row['serial1']),1,0,'C',0);
	$pdf->Cell(40,15,utf8_decode($row['costo'] .'$'),1,1,'C',0);
    $totalCost += $row['costo'];
} 
$pdf->SetFont('Arial','B',10);
$pdf->Cell(190, 20, utf8_decode('Costo Total: ' . $totalCost . ' '.'$'), 0, 1, 'C');


	$pdf->Output();