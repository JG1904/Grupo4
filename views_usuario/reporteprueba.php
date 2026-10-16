<?php
require('../pdf/fpdf.php');

class PDF extends FPDF
{
    // ... (Header and Footer methods remain the same)

    function generatePDF($data)
    {
        $this->AddPage();
        $this->AliasNbPages();
        $this->SetFont('Arial', '', 12);

        // Display the data in the PDF table
        foreach ($data as $row) {
            $this->SetX(20);
            $column1 = isset($row[0]) ? utf8_decode($row[0]) : '';
            $column2 = isset($row[1]) ? utf8_decode($row[1]) : '';
            $this->Cell(80, 15, $column1, 1, 0, 'C');
            $this->Cell(80, 15, $column2, 1, 1, 'C');
        }

        $this->Output('output.pdf', 'I');
    }
}

if (isset($_POST["submit"])) {
    $targetDir = "uploads/";
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $originalFileName = $_FILES["fileInput"]["name"];
    $fileExtension = pathinfo($originalFileName, PATHINFO_EXTENSION);

    if ($fileExtension == "txt" || $fileExtension == "dnr") {
        $targetFilePath = $targetDir . uniqid() . '.' . $fileExtension;
        move_uploaded_file($_FILES["fileInput"]["tmp_name"], $targetFilePath);

        $fileContent = file_get_contents($targetFilePath);

        // Process the file content to extract the data for the PDF
        $data = []; // Initialize an array to store the extracted data

        // Split the content into rows based on line breaks and then further process the rows
        $rows = explode("\n", $fileContent);
        foreach ($rows as $row) {
            // Split each row into columns based on a specific delimiter
            $columns = explode(';', $row);
            // Extract and sanitize the data from the columns
            $column1 = isset($columns[0]) ? utf8_decode(trim($columns[0])) : '';
            $column2 = isset($columns[1]) ? utf8_decode(trim($columns[1])) : '';
            

            // Add the extracted data to the array
            $data[] = [$column1, $column2];
        }

        // Create the PDF using the extracted data
        $pdf = new PDF();
        $pdf->generatePDF($data);
    } else {
        echo "Only .txt or .dnr files are allowed.";
    }
}