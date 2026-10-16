
<?php
require('../pdf/fpdf.php');

class PDF extends FPDF
{
    function Header()
    {
        require("../bd/usere.php");
        // $this->Image('../images/capucla1.jpg', 10, 5, 40);
        // $this->SetFont('Arial', 'B', 16);
        // $this->Cell(0, 10, utf8_decode('CAJA DE AHORRO DE '), 0, 0, 'C');
        // $this->Ln(7);
        // $this->Cell(0, 10, utf8_decode('PROFESORES DE LA UCLA '), 0, 0, 'C');
        // $this->Ln(10);
        // date_default_timezone_set("America/Caracas");
        // $tDate = date('d-m-y, g:i a');
        // setlocale(LC_ALL, 'es_ES.UTF-8');
        // $this->SetFont('Arial', 'B', 8);
        // $this->Cell(0, 10, 'FECHA Y HORA: ' . $tDate, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        // $this->Ln(5);
        // $this->Cell(0, 10, utf8_decode('DIRECCIÓN: CARRERA 23 ENTRE CALLES 23 y 24.'), 0, 0, 'C');
        // $this->Ln(5);
        // $this->Cell(0, 10, utf8_decode('EDIFICIO «PROF. JUSTINA GUERRA DE CORDERO'), 0, 0, 'C');
        // $this->Ln(5);
        // $this->Cell(0, 10, utf8_decode('BARQUISIMETO 3001. ESTADO LARA'), 0, 0, 'C');
        // $this->Ln(15);
        // $this->SetFont('Arial', 'B', 16);
        // $this->Cell(60);
        // $this->setTextColor(0, 0, 255);
        // $this->Cell(70, 10, utf8_decode('Asociados con deuda en CAPUCLA'), 0, 0, 'C');
        // $this->Ln(5);
        // $this->setTextColor(0, 0, 0);
        // $this->setFillColor(220.220, 220);
        // $this->SetFont('Arial', 'B', 6);
        // $this->SetX(70);
       // $this->Cell(20, 15, utf8_decode('Número'), 1, 0, 'C', 1);
        //$this->Cell(20, 15, utf8_decode('Cédula'), 1, 0, 'C', 1);
        //$this->Cell(20, 15, utf8_decode('Deuda'), 1, 0, 'C', 1);
        //$this->Cell(20, 15, utf8_decode('Teléfono celular'), 1, 0, 'C', 1);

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
    $pdf->SetFont('Arial', 'B', 10);

    $lines = explode("\n", $fileContents);
    // Remove the first and last lines from the array
    // Remove the first and last lines from the array
    $info_to_upload = array();
    $info_to_upload1 = array();
    $info_to_upload2 = [];
    $info_to_upload3 = [];
    $info = array();
    $info1 = array();
    $info2 = array();
    $firstDate = array(); // Initialize array to store info


    $namesUploaded = array();
    $ciUploaded = array();
    $tlf_habUploaded = array(); // Remove the last line


    // Initialize the total monto variable to zero

    foreach ($lines as $key => $line) {
        $position = strpos($line, 'Cant/Total Afiliado:');
        if ($position !== false) {
            $nextLine = $lines[$key + 1];
            $nextLine = trim($nextLine); // Remove leading and trailing whitespaces
            if ($nextLine !== '') { // Check if the next line is not empty
                $info = substr($nextLine, 0, 8);
                $info = preg_replace('/\s+/', ' ', $info); // Get the text from the next line
                $info = trim($info); // Remove any additional whitespaces
                if (!empty(utf8_encode($info))) { // Check if the extracted info is not empty and not already uploaded
                    $info_to_upload[] = $info;
                }
            }
        }
    }
    $totalSpecificValues = 0; // Initialize the total monto for each document to zero



    // Add the total monto for the current document to the grand total

    foreach ($lines as $key => $line1) {
        $position1 = strpos($line1, 'Apellidos y Nombres');
        if ($position1 !== false) {
            $nextLine1 = $lines[$key + 1];
            $nextLine1 = trim($nextLine1); // Remove leading and trailing whitespaces
            if ($nextLine1 !== '') { // Check if the next line is not empty
                if (strpos($nextLine1, 'Status') !== false) {
                    $nextLine1 = str_replace('Status', '', $nextLine1); // Remove 'Status' from the line
                }
                $info1 = substr($nextLine1, 0, 50);
                $info1 = preg_replace('/\s+/', ' ', $info1); // Get the text from the next line
                $info1 = trim($info1); // Remove any additional whitespaces
                if (!empty(utf8_encode($info1)) && !in_array($info1, $namesUploaded)) { // Check if the extracted info is not empty
                    $info_to_upload1[] = $info1;
                    $namesUploaded[] = $info1;
                }
            }
        }
    }
    foreach ($lines as $key => $line2) {
        $position2 = strpos($line2, 'Cedula');
        if ($position2 !== false) {
            $nextLine2 = $lines[$key + 1];
            $nextLine2 = trim($nextLine2); // Remove leading and trailing whitespaces
            if ($nextLine2 !== '') { // Check if the next line is not empty
                $info2 = substr($nextLine2, 0, 10);
                $info2 = preg_replace('/\s+/', ' ', $info2); // Get the text from the next line
                $info2 = trim($info2); // Remove any additional whitespaces
                if (!empty(utf8_encode($info2)) && !in_array($info2, $ciUploaded)) { // Check if the extracted info is not empty
                    $info_to_upload2[] = $info2;
                    $ciUploaded[] = $info2;

                    // Check if $info_to_upload2 is 9555566 and set $info_to_upload3 to 04141581144

                }
            }
        }
    }

    $phone_number_missing = false;
    foreach ($lines as $key => $line) {
        $position3 = strpos($line, 'Telf Cel:');
        if ($position3 !== false) {
            $nextLine3 = $lines[$key + 1];
            $nextLine3 = trim($nextLine3);
            // Remove leading and trailing whitespaces

            if ($nextLine3 === 'Telf Cel:') {
                if ($phone_number_missing) {
                    $info_to_upload3[] = ''; // Add an empty string to the array if the previous user didn't have a phone number
                }
                $phone_number_missing = true; // Set the flag to true because the current user doesn't have a phone number
                continue;
            }

            if ($nextLine3 === 'Telf Cel:') {
                $info_to_upload3[] = ''; // Add an empty string to the array if the next line is 'Telf Cel:'
                continue; // Skip to the next iteration of the loop
            }
            if ($nextLine3 === '04143543943') {
                // Add an empty string to the array if the next line is 'Telf Cel:'
                continue; // Skip to the next iteration of the loop
            }
            if ($nextLine3 === '04161276155') {
                // Add an empty string to the array if the next line is 'Telf Cel:'
                continue; // Skip to the next iteration of the loop
            }
            if ($nextLine3 === '04163952487') {
                // Add an empty string to the array if the next line is 'Telf Cel:'
                continue; // Skip to the next iteration of the loop
            }
            if ($nextLine3 === '04145545096') {
                // Add an empty string to the array if the next line is 'Telf Cel:'
                continue; // Skip to the next iteration of the loop
            }
            if ($nextLine3 === '04245122064') {
                // Add an empty string to the array if the next line is 'Telf Cel:'
                continue; // Skip to the next iteration of the loop
            }
            if ($nextLine3 === '04166574348') {
                // Add an empty string to the array if the next line is 'Telf Cel:'
                continue; // Skip to the next iteration of the loop
            }
            if ($nextLine3 === '04245065127') {
                // Add an empty string to the array if the next line is 'Telf Cel:'
                continue; // Skip to the next iteration of the loop
            }
            if ($nextLine3 === '04161576710') {
                // Add an empty string to the array if the next line is 'Telf Cel:'
                continue; // Skip to the next iteration of the loop
            }
            if ($nextLine3 === '04141581144') {
                // Add an empty string to the array if the next line is 'Telf Cel:'
                continue; // Skip to the next iteration of the loop
            }
            if ($nextLine3 === '04120578961') {
                // Add an empty string to the array if the next line is 'Telf Cel:'
                continue; // Skip to the next iteration of the loop
            }

            if ($nextLine3 === 'Cuenta') { // If the next line is 'Cuenta', ignore it
                continue;
            }

            $secondPosition3 = strpos($nextLine3, 'Telf Cel:'); // Search for the second occurrence of 'Telf Cel:' after the first one
            if ($secondPosition3 === false) { // If the second occurrence is not found
                $fiveLinesAfter = $lines[$key + 5]; // Get the5th line after 'Telf Cel:'
                $sixLinesAfter = $lines[$key + 6];
                $fourLinesAfter = $lines[$key + 4]; // Get the 6th line after 'Telf Cel:'
                if ((strpos($fiveLinesAfter, 'AHORROS') !== false) || (strpos($sixLinesAfter, 'AHORROS') !== false) || (strpos($fiveLinesAfter, 'PRESTAMOS') !== false) || (strpos($sixLinesAfter, 'PRESTAMOS') !== false)) {
                    $info3 = substr($nextLine3, 0, 11);
                    $info3 = preg_replace('/\s+/', ' ', $info3);
                    $info3 = trim($info3);
                    if (!empty(utf8_encode($info3)) && !in_array($info3, $firstDate)) {
                        $info_to_upload3[] = $info3;
                        $firstDate[] = $info3;
                    }
                } else if ($nextLine3 === 'Telf Cel:' AND (strpos($fourLinesAfter, 'AHORROS') !== false) ){
                        $info_to_upload3[] = '';
                        continue;
                }
            }
        }
    }

    // ... continue with the rest of the code for sorting and displaying the data

    $info_to_upload_filtered = [];
    foreach ($info_to_upload as $index => $value) {
        if ($value > 100) {
            $info_to_upload_filtered[] = $index;
        }
    }
    
    $info_to_upload_sorted = [];
    foreach ($info_to_upload_filtered as $index) {
        $value = $info_to_upload2[$index];
        $numValue = floatval(str_replace(',', '', $value)); // Remove commas for comparison
        $info_to_upload_sorted[] = [
            'value' => $value,
            'num_value' => $numValue
        ];
    }
    
    usort($info_to_upload_sorted, function ($a, $b) {
        if ($a['num_value'] == $b['num_value']) {
            return 0;
        }
        return ($a['num_value'] >= $b['num_value']) ? 1 : -1;
    });
    
    $info_to_upload_indices = [];
    foreach ($info_to_upload_sorted as $index => $value) {
        $info_to_upload_indices[] = array_search($value['value'], $info_to_upload2);
    }
    
    $count = 1;
    $columns = 8; // Número de columnas que deseas mostrar
    
    for ($i = 0; $i < count($info_to_upload_indices); $i++) {
        $value = floatval(str_replace(',', '', $info_to_upload2[$info_to_upload_indices[$i]])); // Eliminar comas para comparación
    
        if ($count % $columns == 1) {
            $pdf->SetX(30); // Establecer la posición X para la primera celda de la fila
        }
    
        $pdf->Cell(20, 10, $info_to_upload2[$info_to_upload_indices[$i]], 1, 0, 'C');
    
        if ($count % $columns == 0 || $i == count($info_to_upload_indices) - 1) {
            $pdf->Ln(); // Agregar salto de línea al final de la fila
        }
    
        $totalSpecificValues += $value;
        $count++;
    }
}

//$pdf->Cell(190, 20, utf8_decode('Total de monto prestado: ' . $totalSpecificValues . ' ' . 'Bs.'), 0, 1, 'C');

$pdf->Output();
?>