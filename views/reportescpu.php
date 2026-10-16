
<?php
require('../pdf/fpdf.php');


class PDF extends FPDF
{
    
// Cabecera de página
function Header()
{
    require ("../bd/usere.php");
    $filtroservicio =($_POST['prueba']);
$sqlTrabajadores = ("SELECT cpu.id, cpu.motivo, cpu.serial1,cpu.marca, cpu.oficina,cpu.estado, cpu.costo,cpu.proce, cpu.memo, cpu.ip,windows1.nombre_windows, marcacpu.marca, oficinas.nombre,estados.estado FROM cpu INNER JOIN  estados ON cpu.estado = estados.codigo_estado INNER JOIN windows1 ON cpu.windows1 = windows1.id INNER JOIN  oficinas
ON cpu.oficina = oficinas.id INNER JOIN marcacpu
ON cpu.marca = marcacpu.id WHERE cpu.marca = '$filtroservicio' ORDER BY cpu.marca");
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
    $this->Cell(70,10,utf8_decode('Reporte de CPU de acuerdo a su marca: '),0,0,'C');
    $this->Ln(10);

    while ($row=$query->fetch_assoc()) {
        $this->Cell(190,10,utf8_decode($row['marca']),0,0,'C');
    } 
    // Salto de línea
    // Salto de línea
    $this->Ln(10);
    $this->setTextColor(0,0,0);
    $this->setFillColor(220.220,220); 
    $this->SetFont('Arial','B',7);
    $this->SetX(5);
    $this->Cell(40,15,utf8_decode('Oficina'),1,0,'C',1);
    $this->Cell(30,15,'Operatividad',1,0,'C',1);
    $this->Cell(30,15,utf8_decode('Costo en dólares ($)'),1,0,'C',1);
    $this->Cell(20,15,utf8_decode('Procesador'),1,0,'C',1);
    $this->Cell(20,15,'Memoria',1,0,'C',1);
    $this->Cell(40,15,utf8_decode('Versión de Windows'),1,0,'C',1);
    $this->Cell(20,15,utf8_decode('Dirección IP'),1,1,'C',1);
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
$sqlTrabajadores = ("SELECT cpu.id, cpu.motivo, cpu.serial1,cpu.marca, cpu.oficina,cpu.estado, cpu.costo,cpu.proce, cpu.memo, cpu.ip,windows1.nombre_windows, marcacpu.marca, oficinas.nombre,estados.estado FROM cpu INNER JOIN  estados ON cpu.estado = estados.codigo_estado INNER JOIN windows1 ON cpu.windows1 = windows1.id INNER JOIN  oficinas
ON cpu.oficina = oficinas.id INNER JOIN marcacpu
ON cpu.marca = marcacpu.id WHERE cpu.marca = '$filtroservicio' ORDER BY cpu.marca");
$query = mysqli_query($con, $sqlTrabajadores);
$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial','B',7);
$totalCost = 0; // Initialize total cost variable

    // ... (previous code remains unchanged)

    // Calculate total cost
    


while ($row=$query->fetch_assoc()) {
    $pdf->SetX(5);
    $pdf->Cell(40,15,utf8_decode($row['nombre']),1,0,'C',0);
    if ($row['estado'] == "Inactivo") {
        $pdf->Cell(30, 15, utf8_decode($row['estado'] . ' (' . $row['motivo'] . ')'), 1, 0, 'C', 0);
    } else {
        $pdf->Cell(30, 15, utf8_decode($row['estado']), 1, 0, 'C', 0);
    }
	$pdf->Cell(30,15,utf8_decode($row['costo'] .'$'),1,0,'C',0);
    $totalCost += $row['costo'];
    $pdf->Cell(20,15,utf8_decode($row['proce']),1,0,'C',0);
    $pdf->Cell(20,15,utf8_decode($row['memo']),1,0,'C',0);
    $pdf->Cell(40,15,utf8_decode($row['nombre_windows']),1,0,'C',0);
    $pdf->Cell(20,15,utf8_decode($row['ip']),1,1,'C',0);

} 
$pdf->SetFont('Arial','B',10);
$pdf->Cell(190, 20, utf8_decode('Costo Total: ' . $totalCost . ' '.'$'), 0, 1, 'C');


	$pdf->Output();