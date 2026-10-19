<?php

require_once "conexion.php";

class insertar_comparacion
{
    private $con;

    public function __construct()
    {
        $conexion = new cone();
        $this->con = $conexion->connect();
        $this->con->set_charset('utf8mb4');
    }

    public function insertar_comparacion()
    {
        $this->__construct();
        $fileContents = file_get_contents($_FILES['userFiles']['tmp_name'][0]);
        $lines = explode("\n", $fileContents);
        array_shift($lines); // Remove the first line
        array_pop($lines); // Remove the last line
        array_pop($lines); 
        foreach ($lines as $index => $line) {
            if ($index % 2 == 0) {
                $cedula = substr($line, 14, 8); // Get characters 15 to 22 of the line
                $monto = intval(substr($line, 64, 4)); // Get the monto as an integer
                $usuario = substr($lines[$index+1], 30, 50); // Get the username from the next line

                $resultset_1 = $this->con->query("select * from texto WHERE cedula='".$cedula."' AND nombre='".$usuario."' AND monto='".$monto."'");
                $count = mysqli_num_rows($resultset_1);

                if ($count == 0) {
                    $stmt = $this->con->prepare('INSERT INTO texto (cedula, nombre, monto) VALUES (?, ?, ?)');
                    $stmt->bind_param('isi', $cedula, $usuario, $monto);
                    $stmt->execute();

                    if ($stmt == true) {
                        // Continue the loop to insert the remaining lines
                        continue;
                        header("Location:info.php?msg1=insert");
                    } else {
                        echo "Registro falló. Intenta otra vez!";
                    }
                } else {
                    header("Location:addinfo_admin.php?msg1=insert");
                }
            }
        }

        // Close the database connection
        $this->con->close();
      header("Location:info.php?msg1=insert");
    }
}
?>