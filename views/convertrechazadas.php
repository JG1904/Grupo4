
<?php
require('../pdf/fpdf.php');

class PDF extends FPDF
{
    function Header()
    {
        require("../bd/usere.php");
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
        $i = 0;
        $fileCount = count($_FILES['userFiles']['name']);
        for ($i = 0; $i < $fileCount; $i++) 
            $fileContents = file_get_contents($_FILES['userFiles']['tmp_name'][$i]);
$lines = explode("\n", $fileContents);
        $firstLine = $lines[0];
        $fecha = date('d-m-Y', strtotime(substr($firstLine, 49, 8)));
        $title = utf8_decode('Reporte de comisiones rechazadas ' . $fecha);
        $this->Cell(70, 10, $title, 0, 0, 'C');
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

$pdf = new PDF();
$pdf->AliasNbPages();
$totalMonto1 = 0;
$fileCount = count($_FILES['userFiles']['name']);
for ($i = 0; $i < $fileCount; $i++) {
    $fileContents = file_get_contents($_FILES['userFiles']['tmp_name'][$i]);
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 6);

    $lines = explode("\n", $fileContents);

    // Remove the first and last lines from the array
    array_shift($lines); // Remove the first line
    array_pop($lines);
    array_pop($lines); // Remove the last line

    $totalMonto = 0;
    // Initialize the total monto variable to zero
    if (count($lines) < 2) {
        $pdf->Cell(0, 10, 'El documento .txt solo tiene una línea.', 0, 1);
    } else {
        foreach ($lines as $index => $line) {
            if (!empty($line)) {
                if ($index % 2 == 0) {
                    $pdf->SetX(2);
                    $codigoCaja = substr($line, 0, 4); // Get the first four characters of the line
                    $rif = substr($line, 4, 10); // Get characters 5 to 14 of the line
                    $cedula = substr($line, 14, 8); // Get characters 15 to 22 of the line
                    $ctaBancaria = substr($line, 23, 30); // Get characters 31 to 53 of the line
                    $monto = intval(substr($line, 64, 4)); // Get the monto as an integer
                    $condicion = substr($line, 78, 28);
                    $pdf->Cell(20, 10, $codigoCaja, 1, 0, 'C'); // Add the first four characters to the cell
                    $pdf->Cell(15, 10, $rif, 1, 0, 'C');
                    $pdf->Cell(20, 10, $cedula, 1, 0, 'C'); // Add characters 15 to 22 of the line to the cell
                    $pdf->Cell(35, 10, $ctaBancaria, 1, 0, 'C');
                    $pdf->Cell(20, 10, $monto . ' ' . 'Bs.', 1, 0, 'C');
                    $pdf->Cell(40, 10, $condicion, 1, 0, 'C');
                    if (isset($lines[$index + 1])) {
                        $usuario = substr($lines[$index + 1], 30, 50);
                        $pdf->Cell(55, 10, $usuario, 1, 0, 'C'); // Add the username to the cell// Get the username from the next line
                    } else {
                        $usuario = '';
                    }

                    $totalMonto += $monto;
                    // Add the monto to the total
                    $pdf->Ln();
                }
            }
        }

        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(190, 20, utf8_decode('Total de monto rechazado: ' . $totalMonto . ' ' . 'Bs.'), 0, 1, 'C');
        $pdf->Ln();
        $totalMonto1 += $totalMonto;
    }
    if ($i === $fileCount - 1) {
        $pdf->Cell(190, 20, utf8_decode('Total de monto rechazado en todos los documentos: ' . $totalMonto1 . ' ' . 'Bs.'), 0, 1, 'C');
    }
}

$pdf->Output();

?>