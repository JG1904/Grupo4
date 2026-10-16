if (isset($_GET['filename'])) {
    $filename = $_GET['filename'];
} else {
    // Set a default filename if not provided
    $filename = 'user_data.txt';
}

// Create a new PDF instance
$pdf = new PDF();
$pdf->AddPage();

// Set font and table header

// Read text file and create table rows
$data = readTextFile($filename);
$pdf->SetFont('Arial', '', 12);
if (!empty($data)) {
    foreach ($data as $row) {
        $this->SetX(20);
        $pdf->Cell(40, 10, $row[0], 1);
        $pdf->Cell(40, 10, $row[1], 1);
        $pdf->Ln();
    }
} else {
    $pdf->Cell(0, 10, 'No data found', 1, 0, 'C');
}

// Output the PDF
$pdf->Output();