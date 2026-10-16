        foreach ($rows as $row) {
            foreach ($row as $column) {
                $pdf->Cell(30, 10, $column, 1);
            }
            $pdf->Ln();
        }

        if (isset($_POST["submit"])) {
    $targetDir = "uploads/";
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $originalFileName = $_FILES["fileInput"]["name"];
    $fileExtension = pathinfo($originalFileName, PATHINFO_EXTENSION);
    $fileName = uniqid() . '.' . $fileExtension;
    $targetFilePath = $targetDir . $fileName;
    $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);

    if ($fileType == "txt" || $fileType == "dnr") {
        move_uploaded_file($_FILES["fileInput"]["tmp_name"], $targetDir . $fileName);

        $fileContent = file_get_contents($targetFilePath);

        // Split the content into different rows based on line breaks
        $rows = explode("\n", $fileContent);

        require_once('../pdf/fpdf.php');
        $pdf = new PDF();
        $pdf->AddPage();
        $pdf->AliasNbPages();
        $pdf->SetFont('Arial', '', 12);


        // Display the separated rows and columns in the PDF
        if($fileContent)
        while (!feof($fileContent)) {
            $line = fgets($fileContent);
        
            // Split the line into columns
            $data = explode(" ", $line);
        
            // Add the data to the table
            foreach ($data as $column) {
                $pdf->Cell(40, 10, $column, 1);
            }
        
            $pdf->Ln();
        }

        $pdf->Output('output.pdf', 'I');
    } else {
        echo "Only .txt or .dnr files are allowed.";
    }
}

<?php
require('../pdf/fpdf.php');
require('../PHPExcel/Classes/PHPExcel.php');
class PDF extends FPDF
{
    function Header()
    {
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
        $this->Cell(70, 10, utf8_decode('Reporte de mouse de acuerdo a su ubicación: '), 0, 0, 'C');
        $this->Ln(10);
        $this->Ln(20);
        $this->setTextColor(0, 0, 0);
        $this->setFillColor(220.220, 220);
        $this->SetFont('Arial', 'B', 7);
        $this->SetX(20);
        $this->Cell(20, 15, utf8_decode('RIF'), 1, 0, 'C', 1);
        $this->Cell(30, 15, utf8_decode('N° de cédula'), 1, 0, 'C', 1);
        $this->Cell(30, 15, utf8_decode('N° de cuenta'), 1, 0, 'C', 1);
        $this->Cell(30, 15, utf8_decode('Monto'), 1, 0, 'C', 1);
        $this->Cell(50, 15, utf8_decode('Nombre'), 1, 1, 'C', 1);
        $this->setFillColor(127, 255, 0);
    }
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

// ... (previous code remains the same)

if (isset($_POST["submit"])) {
    $targetDir = "uploads/";
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $originalFileName = $_FILES["fileInput"]["name"];
    $fileExtension = pathinfo($originalFileName, PATHINFO_EXTENSION);
    $fileName = uniqid() . '.' . $fileExtension;
    $targetFilePath = $targetDir . $fileName;
    $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);

    if ($fileType == "xlsx") {
        move_uploaded_file($_FILES["fileInput"]["tmp_name"], $targetFilePath);

        // Read the Excel file using PHPExcel
        $reader = PHPExcel_IOFactory::createReader('Excel2007');
        $spreadsheet = $reader->load($targetFilePath);
        $worksheet = $spreadsheet->getActiveSheet();

        // Create a new PDF using FPDF
        $pdf = new PDF();
        $pdf->AddPage();
        $pdf->AliasNbPages();
        $pdf->SetFont('Arial', '', 12);

        // Process the data from the Excel file and add it to the PDF
        foreach ($worksheet->toArray() as $row) {
            foreach ($row as $column) {
                $pdf->Cell(30, 10, $column, 1);
            }
            $pdf->Ln();
        }

        // Output the PDF
        $pdf->Output('output.pdf', 'I');
    } else {
        echo "Only .xlsx files are allowed.";
    }
}
?>