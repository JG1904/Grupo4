
<?php
require('../pdf/fpdf.php');
$id = $_GET['id'];
$fechaini = $_GET['fechaini'];
$cantini = $_GET['cantini'];
$dineroini = $_GET['dineroini'];
$dolarini = $_GET['dolarini'];
$fechaactual = $_GET['fechaactual'];
$cantactual = $_GET['cantactual'];
$dineroactual = $_GET['dineroactual'];
$dolaractual = $_GET['dolaractual'];

class PDF extends FPDF
{
    private $id;
    private $fechaini;
    private $cantini;
    private $dineroini;
    private $dolarini;
    private $fechaactual;
    private $cantactual;
    private $dineroactual;
    private $dolaractual;

    function __construct($id, $fechaini, $cantini, $dineroini, $dolarini, $fechaactual, $cantactual, $dineroactual, $dolaractual)
    {
        parent::__construct();
        $this->id = $id;
        $this->fechaini = $fechaini;
        $this->cantini = $cantini;
        $this->dineroini = $dineroini;
        $this->dolarini = $dolarini;
        $this->fechaactual = $fechaactual;
        $this->cantactual = $cantactual;
        $this->dineroactual = $dineroactual;
        $this->dolaractual = $dolaractual;
    }

    // Cabecera de página
    function Header()
    {
        require ("../bd/usere.php");
        $fechaInit = date("d-m-Y", strtotime($this->fechaini));
        $fechaFin  = date("d-m-Y", strtotime($this->fechaactual));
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
        $this->Cell(70,10,utf8_decode('Medición de Cobranzas'),0,0,'C');
        $this->Ln(10);
        $this->Cell(190,10,utf8_decode("Entre '$fechaInit' y '$fechaFin'"),0,0,'C');
        // Salto de línea
        // Salto de línea
        $this->Ln(20);

        $this->setTextColor(0,0,0);
        $this->setFillColor(220.220,220); 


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
        $this->Cell(0,10,utf8_decode('Página ').$this->PageNo().'/{nb}',0,0,'C');
    }
}

require ("../bd/usere.php");
$id = $_GET['id'];
$fechaini = $_GET['fechaini'];
$cantini = $_GET['cantini'];
$dineroini = $_GET['dineroini'];
$dolarini = $_GET['dolarini'];
$fechaactual = $_GET['fechaactual'];
$cantactual = $_GET['cantactual'];
$dineroactual = $_GET['dineroactual'];
$dolaractual = $_GET['dolaractual'];

$pdf = new PDF($id, $fechaini, $cantini, $dineroini, $dolarini, $fechaactual, $cantactual, $dineroactual, $dolaractual);

$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial','B',7);
$totalCost1 = 0;
$totalCost2 = 0;
$totaldinero1 = 0;
$totaldinero2 = 0;
$totaldolar1 = 0;
$totaldolar2 = 0;
$pdf->SetFont('Arial', 'B', 20);
$pdf->Cell(0, 10, utf8_decode('Reporte Inicial'), 0, 1, 'C');
$pdf->Ln(5);
$pdf->setTextColor(0,0,0);
$pdf->setFillColor(220.220,220); 
$pdf->SetFont('Arial','B',10);
$pdf->SetX(20);
$pdf->Cell(60,15,utf8_decode('Cantidad Inicial de Afiliados'),1,0,'C',1);
$pdf->Cell(120,15,'Cantidad Inicial de Dinero por Cobrar',1,1,'C',1);


    $pdf->SetX(20);
    $pdf->Cell(60,15,utf8_decode($cantini),1,0,'C',0);
    $pdf->Cell(60,15,utf8_decode($dineroini.' ' .'Bs.'),1,0,'C',0);
    $pdf->Cell(60,15,utf8_decode($dolarini.' ' .'$'),1,1,'C',0);
    $totalCost1 += $cantini;
    $totaldinero1 += $dineroini;
    $totaldolar1 += $dolarini;


$pdf->Ln(10);
$pdf->SetFont('Arial', 'B', 20);
$pdf->Cell(0, 10, utf8_decode('Reporte Final'), 0, 1, 'C');
$pdf->Ln(5);
$pdf->setTextColor(0,0,0);
$pdf->setFillColor(127,255,0); 
$pdf->SetFont('Arial','B',10);
$pdf->SetX(20);
$pdf->Cell(60,15,utf8_decode('Cantidad Actual de Afiliados'),1,0,'C',1);
$pdf->Cell(120,15,'Cantidad Actual de Dinero por Cobrar',1,1,'C',1);

    $pdf->SetX(20);
    $pdf->Cell(60,15,utf8_decode($cantactual),1,0,'C',0);
    $pdf->Cell(60,15,utf8_decode($dineroactual.' ' .'Bs.'),1,0,'C',0);
    $pdf->Cell(60,15,utf8_decode($dolaractual.' ' .'$'),1,1,'C',0);
    $totalCost2 += $cantactual;
    $totaldinero2 += $dineroactual;
    $totaldolar2+= $dolaractual;

$totalCost3 = $totalCost1-$totalCost2;
$totaldinero3 = $totaldinero1-$totaldinero2;
$totaldolar3 = $totaldolar1-$totaldolar2;
$pdf->Ln();

$pdf->SetFont('Arial', 'B', 20);
$pdf->Cell(0, 10, utf8_decode('Resultados'), 0, 1, 'C');
$pdf->Ln(5);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 10, utf8_decode('Diferencia de Afiliados: ' . $totalCost3 . ' ' . 'Asociados (Pagaron)'), 0, 1, 'L');
$pdf->Cell(0, 10, utf8_decode('Resultado de la Gestión de Cobranza: ' . $totaldinero3 . ' ' . 'Bs.'), 0, 1, 'L');
$pdf->SetX(85);
$pdf->Cell(0, 8, utf8_decode('  ' . $totaldolar3 . ' ' . '$'), 0, 1, 'L');

//$pdf->Cell(0, 10, utf8_decode($resultado), 0, 1, 'C');


	$pdf->Output();
