
<?php
require('../pdf/fpdf.php');


class PDF extends FPDF
{
    
// Cabecera de página
function Header()
{
    require ("../bd/usere.php");
    $filtroservicio =($_POST['prueba']);
    $sqlTrabajadores = "SELECT bateria.id, bateria.tipo, bateria.motivo,bateria.serial1,bateria.marca, bateria.oficina,bateria.estado, bateria.costo, marcabateria.marca, oficinas.nombre,estados.estado FROM bateria INNER JOIN  estados ON bateria.estado = estados.codigo_estado INNER JOIN  oficinas
    ON bateria.oficina = oficinas.id INNER JOIN marcabateria
    ON bateria.marca = marcabateria.id WHERE bateria.oficina = '$filtroservicio'
    UNION
    SELECT corneta.id, corneta.motivo, corneta.tipo, corneta.serial1,corneta.marca, corneta.oficina,corneta.estado, corneta.costo, marcacorneta.marca, oficinas.nombre,estados.estado FROM corneta INNER JOIN  estados ON corneta.estado = estados.codigo_estado INNER JOIN  oficinas
    ON corneta.oficina = oficinas.id INNER JOIN marcacorneta
    ON corneta.marca = marcacorneta.id WHERE corneta.oficina = '$filtroservicio' 
    UNION
    SELECT cpu.id, cpu.motivo,cpu.tipo, cpu.serial1,cpu.marca, cpu.oficina,cpu.estado, cpu.costo,marcacpu.marca, oficinas.nombre,estados.estado FROM cpu INNER JOIN  estados ON cpu.estado = estados.codigo_estado INNER JOIN  oficinas
ON cpu.oficina = oficinas.id INNER JOIN marcacpu
ON cpu.marca = marcacpu.id WHERE cpu.oficina = '$filtroservicio'
UNION
SELECT impre.id, impre.motivo,impre.tipo, impre.serial1, impre.marca, impre.oficina,impre.estado, impre.costo, marcaimpre.marca, oficinas.nombre,estados.estado FROM impre INNER JOIN  estados ON impre.estado = estados.codigo_estado INNER JOIN  oficinas
    ON impre.oficina = oficinas.id INNER JOIN marcaimpre
    ON impre.marca = marcaimpre.id WHERE impre.oficina = '$filtroservicio'
    UNION
SELECT laptop.id, laptop.tipo,laptop.motivo,laptop.serial1,laptop.marca, laptop.oficina,laptop.estado, laptop.costo, marcalaptop.marca, oficinas.nombre,estados.estado FROM laptop INNER JOIN  estados ON laptop.estado = estados.codigo_estado INNER JOIN  oficinas
ON laptop.oficina = oficinas.id INNER JOIN marcalaptop
ON laptop.marca = marcalaptop.id WHERE laptop.oficina = '$filtroservicio'
UNION
SELECT mikrotik.id, mikrotik.motivo, mikrotik.motivo,mikrotik.serial1, mikrotik.marca, mikrotik.oficina,mikrotik.estado, mikrotik.costo, marcamikrotik.marca, oficinas.nombre,estados.estado FROM mikrotik INNER JOIN  estados ON mikrotik.estado = estados.codigo_estado INNER JOIN  oficinas
    ON mikrotik.oficina = oficinas.id INNER JOIN marcamikrotik
    ON mikrotik.marca = marcamikrotik.id WHERE mikrotik.marca = '$filtroservicio'
    UNION
    SELECT modem.id, MODEM.TIPO, modem.motivo, modem.serial1, modem.marca, modem.oficina,modem.estado, modem.costo, marcamodem.marca, oficinas.nombre,estados.estado FROM modem INNER JOIN  estados ON modem.estado = estados.codigo_estado INNER JOIN  oficinas
ON modem.oficina = oficinas.id INNER JOIN marcamodem
ON modem.marca = marcamodem.id WHERE modem.oficina = '$filtroservicio'
UNION
SELECT monitor.id, monitor.tipo, monitor.motivo,monitor.serial1, monitor.marca, monitor.oficina,monitor.estado, monitor.costo, marcamonitor.marca, oficinas.nombre,estados.estado FROM monitor INNER JOIN  estados ON monitor.estado = estados.codigo_estado INNER JOIN  oficinas
ON monitor.oficina = oficinas.id INNER JOIN marcamonitor
ON monitor.marca = marcamonitor.id WHERE monitor.oficina = '$filtroservicio'
UNION
SELECT mouse.id, mouse.tipo, mouse.motivo, mouse.serial1, mouse.marca, mouse.oficina,mouse.estado, mouse.costo, marcamouse.marca, oficinas.nombre,estados.estado FROM mouse INNER JOIN  estados ON mouse.estado = estados.codigo_estado INNER JOIN  oficinas
    ON mouse.oficina = oficinas.id INNER JOIN marcamouse
    ON mouse.marca = marcamouse.id WHERE mouse.oficina = '$filtroservicio'
UNION
SELECT patchpanel.id, patchpanel.tipo,patchpanel.motivo, patchpanel.serial1,patchpanel.marca, patchpanel.oficina,patchpanel.estado, patchpanel.costo, marcapatchpanel.marca, oficinas.nombre,estados.estado FROM patchpanel INNER JOIN  estados ON patchpanel.estado = estados.codigo_estado INNER JOIN  oficinas
ON patchpanel.oficina = oficinas.id INNER JOIN marcapatchpanel
ON patchpanel.marca = marcapatchpanel.id WHERE patchpanel.oficina = '$filtroservicio'
UNION
SELECT router.id, router.tipo, router.motivo, router.serial1, router.marca, router.oficina,router.estado, router.costo, marcarouter.marca, oficinas.nombre,estados.estado FROM router INNER JOIN  estados ON router.estado = estados.codigo_estado INNER JOIN  oficinas
ON router.oficina = oficinas.id INNER JOIN marcarouter
ON router.marca = marcarouter.id WHERE router.oficina = '$filtroservicio'
UNION
SELECT switch.id, switch.tipo,switch.motivo,switch.serial1, switch.marca, switch.oficina,switch.estado, switch.costo, marcaswitch.marca, oficinas.nombre,estados.estado FROM switch INNER JOIN  estados ON switch.estado = estados.codigo_estado INNER JOIN  oficinas
ON switch.oficina = oficinas.id INNER JOIN marcaswitch
ON switch.marca = marcaswitch.id WHERE switch.oficina = '$filtroservicio'
UNION
SELECT teclado.id, teclado.tipo,teclado.motivo, teclado.serial1, teclado.marca, teclado.oficina,teclado.estado, teclado.costo, marcateclado.marca, oficinas.nombre,estados.estado FROM teclado INNER JOIN  estados ON teclado.estado = estados.codigo_estado INNER JOIN  oficinas
ON teclado.oficina = oficinas.id INNER JOIN marcateclado
ON teclado.marca = marcateclado.id WHERE teclado.oficina = '$filtroservicio'
UNION
SELECT ups.id, ups.tipo, ups.motivo, ups.serial1, ups.marca, ups.oficina,ups.estado, ups.costo, marcaups.marca, oficinas.nombre,estados.estado FROM ups INNER JOIN  estados ON ups.estado = estados.codigo_estado INNER JOIN  oficinas
ON ups.oficina = oficinas.id INNER JOIN marcaups
ON ups.marca = marcaups.id WHERE ups.oficina = '$filtroservicio'
UNION
SELECT videobeam.id, videobeam.tipo,videobeam.motivo,videobeam.serial1,videobeam.marca, videobeam.oficina,videobeam.estado, videobeam.costo, marcavideobeam.marca, oficinas.nombre,estados.estado FROM videobeam INNER JOIN  estados ON videobeam.estado = estados.codigo_estado INNER JOIN  oficinas
    ON videobeam.oficina = oficinas.id INNER JOIN marcavideobeam
    ON videobeam.marca = marcavideobeam.id WHERE videobeam.oficina = '$filtroservicio'
    ORDER BY oficina";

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
    $this->Cell(70,10,utf8_decode('Reporte de recursos de acuerdo a su ubicación: '),0,0,'C');
    $this->Ln(10);

    while ($row=$query->fetch_assoc()) {
        $this->Cell(190,10,utf8_decode($row['nombre']),0,0,'C');
    } 
    // Salto de línea
    // Salto de línea
    $this->Ln(10);
    $this->setTextColor(0,0,0);
    $this->setFillColor(220.220,220); 
    $this->SetFont('Arial','B',7);
    $this->SetX(5);
    $this->Cell(40,15,utf8_decode('Tipo de equipo'),1,0,'C',1);
    $this->Cell(40,15,utf8_decode('Marca'),1,0,'C',1);
    $this->Cell(50,15,'Operatividad',1,0,'C',1);
    $this->Cell(40,15,'Serial',1,0,'C',1);
    $this->Cell(30,15,utf8_decode('Costo en dólares ($)'),1,1,'C',1);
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
$sqlTrabajadores = "SELECT bateria.id, bateria.tipo, bateria.motivo,bateria.serial1,bateria.marca, bateria.oficina,bateria.estado, bateria.costo, marcabateria.marca, oficinas.nombre,estados.estado FROM bateria INNER JOIN  estados ON bateria.estado = estados.codigo_estado INNER JOIN  oficinas
ON bateria.oficina = oficinas.id INNER JOIN marcabateria
ON bateria.marca = marcabateria.id WHERE bateria.oficina = '$filtroservicio'
UNION
SELECT corneta.id, corneta.tipo, corneta.motivo, corneta.serial1,corneta.marca, corneta.oficina,corneta.estado, corneta.costo, marcacorneta.marca, oficinas.nombre,estados.estado FROM corneta INNER JOIN  estados ON corneta.estado = estados.codigo_estado INNER JOIN  oficinas
ON corneta.oficina = oficinas.id INNER JOIN marcacorneta
ON corneta.marca = marcacorneta.id WHERE corneta.oficina = '$filtroservicio' 
UNION
SELECT cpu.id, cpu.tipo,cpu.motivo, cpu.serial1,cpu.marca, cpu.oficina,cpu.estado, cpu.costo,marcacpu.marca, oficinas.nombre,estados.estado FROM cpu INNER JOIN  estados ON cpu.estado = estados.codigo_estado INNER JOIN  oficinas
ON cpu.oficina = oficinas.id INNER JOIN marcacpu
ON cpu.marca = marcacpu.id WHERE cpu.oficina = '$filtroservicio'
UNION
SELECT impre.id, impre.tipo,impre.motivo,impre.serial1, impre.marca, impre.oficina,impre.estado, impre.costo, marcaimpre.marca, oficinas.nombre,estados.estado FROM impre INNER JOIN  estados ON impre.estado = estados.codigo_estado INNER JOIN  oficinas
    ON impre.oficina = oficinas.id INNER JOIN marcaimpre
    ON impre.marca = marcaimpre.id WHERE impre.oficina = '$filtroservicio'
    UNION
SELECT laptop.id, laptop.tipo,laptop.motivo,laptop.serial1,laptop.marca, laptop.oficina,laptop.estado, laptop.costo, marcalaptop.marca, oficinas.nombre,estados.estado FROM laptop INNER JOIN  estados ON laptop.estado = estados.codigo_estado INNER JOIN  oficinas
ON laptop.oficina = oficinas.id INNER JOIN marcalaptop
ON laptop.marca = marcalaptop.id WHERE laptop.oficina = '$filtroservicio'
UNION
SELECT mikrotik.id, mikrotik.tipo, mikrotik.motivo,mikrotik.serial1, mikrotik.marca, mikrotik.oficina,mikrotik.estado, mikrotik.costo, marcamikrotik.marca, oficinas.nombre,estados.estado FROM mikrotik INNER JOIN  estados ON mikrotik.estado = estados.codigo_estado INNER JOIN  oficinas
    ON mikrotik.oficina = oficinas.id INNER JOIN marcamikrotik
    ON mikrotik.marca = marcamikrotik.id WHERE mikrotik.marca = '$filtroservicio'
    UNION
    SELECT modem.id, modem.tipo, modem.motivo, modem.serial1, modem.marca, modem.oficina,modem.estado, modem.costo, marcamodem.marca, oficinas.nombre,estados.estado FROM modem INNER JOIN  estados ON modem.estado = estados.codigo_estado INNER JOIN  oficinas
ON modem.oficina = oficinas.id INNER JOIN marcamodem
ON modem.marca = marcamodem.id WHERE modem.oficina = '$filtroservicio'
UNION
SELECT monitor.id, monitor.tipo, monitor.motivo,monitor.serial1, monitor.marca, monitor.oficina,monitor.estado, monitor.costo, marcamonitor.marca, oficinas.nombre,estados.estado FROM monitor INNER JOIN  estados ON monitor.estado = estados.codigo_estado INNER JOIN  oficinas
ON monitor.oficina = oficinas.id INNER JOIN marcamonitor
ON monitor.marca = marcamonitor.id WHERE monitor.oficina = '$filtroservicio'
UNION
SELECT mouse.id, mouse.tipo, mouse.motivo, mouse.serial1, mouse.marca, mouse.oficina,mouse.estado, mouse.costo, marcamouse.marca, oficinas.nombre,estados.estado FROM mouse INNER JOIN  estados ON mouse.estado = estados.codigo_estado INNER JOIN  oficinas
    ON mouse.oficina = oficinas.id INNER JOIN marcamouse
    ON mouse.marca = marcamouse.id WHERE mouse.oficina = '$filtroservicio'
UNION
SELECT patchpanel.id, patchpanel.tipo,patchpanel.motivo, patchpanel.serial1,patchpanel.marca, patchpanel.oficina,patchpanel.estado, patchpanel.costo, marcapatchpanel.marca, oficinas.nombre,estados.estado FROM patchpanel INNER JOIN  estados ON patchpanel.estado = estados.codigo_estado INNER JOIN  oficinas
ON patchpanel.oficina = oficinas.id INNER JOIN marcapatchpanel
ON patchpanel.marca = marcapatchpanel.id WHERE patchpanel.oficina = '$filtroservicio'
UNION
SELECT router.id, router.tipo,router.motivo, router.serial1, router.marca, router.oficina,router.estado, router.costo, marcarouter.marca, oficinas.nombre,estados.estado FROM router INNER JOIN  estados ON router.estado = estados.codigo_estado INNER JOIN  oficinas
ON router.oficina = oficinas.id INNER JOIN marcarouter
ON router.marca = marcarouter.id WHERE router.oficina = '$filtroservicio'
UNION
SELECT switch.id, switch.tipo,switch.motivo,switch.serial1, switch.marca, switch.oficina,switch.estado, switch.costo, marcaswitch.marca, oficinas.nombre,estados.estado FROM switch INNER JOIN  estados ON switch.estado = estados.codigo_estado INNER JOIN  oficinas
ON switch.oficina = oficinas.id INNER JOIN marcaswitch
ON switch.marca = marcaswitch.id WHERE switch.oficina = '$filtroservicio'
UNION
SELECT teclado.id, teclado.tipo,teclado.motivo, teclado.serial1, teclado.marca, teclado.oficina,teclado.estado, teclado.costo, marcateclado.marca, oficinas.nombre,estados.estado FROM teclado INNER JOIN  estados ON teclado.estado = estados.codigo_estado INNER JOIN  oficinas
ON teclado.oficina = oficinas.id INNER JOIN marcateclado
ON teclado.marca = marcateclado.id WHERE teclado.oficina = '$filtroservicio'
UNION
SELECT ups.id, ups.tipo, ups.motivo, ups.serial1, ups.marca, ups.oficina,ups.estado, ups.costo, marcaups.marca, oficinas.nombre,estados.estado FROM ups INNER JOIN  estados ON ups.estado = estados.codigo_estado INNER JOIN  oficinas
ON ups.oficina = oficinas.id INNER JOIN marcaups
ON ups.marca = marcaups.id WHERE ups.oficina = '$filtroservicio'
UNION
SELECT videobeam.id, videobeam.tipo,videobeam.motivo,videobeam.serial1,videobeam.marca, videobeam.oficina,videobeam.estado, videobeam.costo, marcavideobeam.marca, oficinas.nombre,estados.estado FROM videobeam INNER JOIN  estados ON videobeam.estado = estados.codigo_estado INNER JOIN  oficinas
    ON videobeam.oficina = oficinas.id INNER JOIN marcavideobeam
    ON videobeam.marca = marcavideobeam.id WHERE videobeam.oficina = '$filtroservicio'
ORDER BY oficina";

$query = mysqli_query($con, $sqlTrabajadores);
$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial','B',7);
$totalCost =0;
while ($row=$query->fetch_assoc()) {
    $pdf->SetX(5);
    $pdf->Cell(40,15,utf8_decode($row['tipo']),1,0,'C',0);
    $pdf->Cell(40,15,utf8_decode($row['marca']),1,0,'C',0);

    if ($row['estado'] == "Inactivo") {
        $pdf->Cell(50, 15, utf8_decode($row['estado'] . ' (' . $row['motivo'] . ')'), 1, 0, 'C', 0);
    } else {
        $pdf->Cell(50, 15, utf8_decode($row['estado']), 1, 0, 'C', 0);
    }
    $pdf->Cell(40,15,utf8_decode($row['serial1']),1,0,'C',0);
	$pdf->Cell(30,15,utf8_decode($row['costo'] .'$'),1,1,'C',0);
    $totalCost += $row['costo'];

} 
$pdf->SetFont('Arial','B',10);
$pdf->Cell(190, 20, utf8_decode('Costo Total: ' . $totalCost . ' '.'$'), 0, 1, 'C');


	$pdf->Output();