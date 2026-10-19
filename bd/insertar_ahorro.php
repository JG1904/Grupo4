<?php

require_once "conexion.php";

class UploadFile
{
    private $con;

    public function __construct()
    {
        $conexion = new cone();
        $this->con = $conexion->connect();
        $this->con->set_charset('utf8mb4');
    }

    public function uploadFile()
    {
        $this->__construct();

        if (isset($_FILES['uploaded_file'])) {
            $file = $_FILES['uploaded_file'];
            $fileContents = file_get_contents($file['tmp_name']);
            $lines = explode("\n", $fileContents);

            $info_to_upload = array();
            $info_to_upload1 = array();
            $info_to_upload2 = array(); 
            $firstDate = null;// Initialize array to store info
            $info_to_upload4 = array(); 

            $namesUploaded = array();
            $ciUploaded = array();
            $tlf_habUploaded = array();
// Array to store names already uploaded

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
                        if (!empty(utf8_encode($info2))&& !in_array($info2, $ciUploaded)) { // Check if the extracted info is not empty
                            $info_to_upload2[] = $info2;
                            $ciUploaded[] = $info2;
                        }
                    }
                }
            }

            foreach ($lines as $key => $line) {
                $position3 = strpos($line, 'Fecha:');
                if ($position3 !== false) {
                    $nextLine3 = $lines[$key + 1];
                    $nextLine3 = trim($nextLine3); // Remove leading and trailing whitespaces
                    if ($nextLine3 !== '') { // Check if the next line is not empty
                        $info3 = substr($nextLine3, 0, 10);
                        $info3 = preg_replace('/\s+/', ' ', $info3); // Get the text from the next line
                        $info3 = trim($info3); // Remove any additional whitespaces
                        if (!empty(utf8_encode($info3)) && $firstDate === null) { // Check if the extracted info is not empty and it's the first date found
                            $firstDate = $info3;
                        }
                    }
                }
            }

            foreach ($lines as $key => $line4) {
                $position4 = strpos($line4, 'Telf Hab:');
                if ($position4 !== false) {
                    $nextLine4 = $lines[$key + 1];
                    $nextLine4 = trim($nextLine4); // Remove leading and trailing whitespaces
                    if ($nextLine4 !== '') { // Check if the next line is not empty
                        if (strpos($nextLine4, 'Telf Cel:') === false) { // Check if the next line does not contain 'Telf Cel:'
                            $info4 = substr($nextLine4, 0, 11);
                            $info4 = preg_replace('/\s+/', ' ', $info4); // Get the text from the next line
                            $info4 = trim($info4); // Remove any additional whitespaces
                            if (!empty(utf8_encode($info4)) && !in_array($info4, $tlf_habUploaded)) { // Check if the extracted info is not empty
                                $info_to_upload4[] = $info4;
                                $tlf_habUploaded[] = $info4;
                            } else {
                                $info_to_upload4[] = null; // Assign null if the user doesn't have a phone number
                            }
                        } else {
                            $info_to_upload4[] = null; // Assign null if the user doesn't have a phone number
                        }
                    }
                }
            }

            $resultset_1 = $this->con->query("SELECT * FROM prestamos_ahorros WHERE totalafiliado IN ('" . implode("','", $info_to_upload) . "') AND nombre IN ('" . implode("','", $info_to_upload1) . "') AND cedula IN ('" . implode("','", $info_to_upload2) . "') AND fecha = '" . $firstDate . "' AND tlf_hab IN ('" . implode("','", $info_to_upload4) . "')");
            $count = mysqli_num_rows($resultset_1);
            
            if ($count == 0) { // If the combination does not exist, proceed with insertion
                if (!empty($info_to_upload) && !empty($info_to_upload1) && !empty($info_to_upload2) && $firstDate !== null && !empty($info_to_upload4)) {
                    foreach ($info_to_upload as $key => $info) {
                        $stmt = $this->con->prepare('INSERT INTO prestamos_ahorros (totalafiliado, nombre, cedula, fecha, tlf_hab) VALUES (?, ?, ?, ?, ?)');
                        $stmt->bind_param('ssiss', $info, $info_to_upload1[$key], $info_to_upload2[$key], $firstDate, $info_to_upload4[$key]);
                        $stmt->execute();
                        if (!$stmt) {
                            echo "Error al insertar el registro. ¡Inténtalo de nuevo!";
                            break;
                        }
                    }
                    // Insert successful
                    header("Location: prestamos_info.php?msg1=insert");
                } else {
                    echo "No se encontró información válida para insertar.";
                }
            } else {
                // Combination already exists, redirect to addinfo_admin.php
                header("Location: prestamos.php?msg1=insert");
            }
        

            // Retrieve the data in ascending order
            $result = $this->con->query('SELECT * FROM prestamos_ahorros WHERE totalafiliado <> "" ORDER BY totalafiliado ASC');
            $result1 = $this->con->query('SELECT * FROM prestamos_ahorros WHERE nombre <> "" ORDER BY nombre ASC');
            $result2 = $this->con->query('SELECT * FROM prestamos_ahorros WHERE cedula <> "" ORDER BY cedula ASC');
            $result3 = $this->con->query('SELECT * FROM prestamos_ahorros WHERE fecha <> "" ');
            $result4 = $this->con->query('SELECT * FROM prestamos_ahorros WHERE tlf_hab <> "" ');
            // Display the data
            while ($row = $result->fetch_assoc()) {
                echo utf8_decode($row['totalafiliado']) . "<br>";
            }
            while ($row1 = $result1->fetch_assoc()) {
                echo utf8_decode($row1['nombre']) . "<br>";
            }
            while ($row2 = $result2->fetch_assoc()) {
                echo utf8_decode($row2['cedula']) . "<br>";
            }
            while ($row3 = $result3->fetch_assoc()) {
                echo utf8_decode($row3['fecha']) . "<br>";
            }
            while ($row4 = $result4->fetch_assoc()) {
                echo utf8_decode($row4['tlf_hab']) . "<br>";
            }

            // Close the database connection
            $this->con->close();
        }
    }
}

?>