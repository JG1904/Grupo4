<?php

require_once "conexion.php";

class insertar_info
{
    private $con;

    public function __construct()
    {
        $conexion = new cone();
        $this->con = $conexion->connect();
        $this->con->set_charset('utf8mb4');
    }

    public function insertar_info()
    {
        $this->__construct();
        $fileContents = file_get_contents($_FILES['userFiles']['tmp_name'][0]);
        $lines = explode("\n", $fileContents);
        $firstLine = $lines[0];
        $fecha = date('d-m-Y', strtotime(substr($firstLine, 49, 8)));
        array_shift($lines); // Remove the first line
        array_pop($lines); // Remove the last line
        array_pop($lines);

        foreach ($lines as $index => $line) {
            if ($index % 2 == 0) {
                $cedula = substr($line, 14, 8); // Get characters 15 to 22 of the line
                $monto = intval(substr($line, 64, 4)); // Get the monto as an integer
                $usuario = substr($lines[$index + 1], 30, 50); // Get the username from the next line
                $codigo = substr($line, 0, 4); // Get the first four characters of the line
                $rif = substr($line, 4, 10); // Get characters 5 to 14 of the line
                $banco = substr($line, 23, 30); // Get characters 31 to 53 of the line
                $cond = substr($line, 78, 28);
                $resultset_1 = $this->con->query("select * from texto WHERE cedula='" . $cedula . "' AND nombre='" . $usuario . "' AND monto='" . $monto . "' AND rif='" . $rif . "' AND banco='" . $banco . "' AND cond='" . $cond . "' AND codigo='" . $codigo . "'");
                $count = mysqli_num_rows($resultset_1);

                if ($count == 0) {
                    $stmt = $this->con->prepare('INSERT INTO texto (cedula, nombre, monto, rif, banco, cond, codigo,fecha) VALUES (?, ?, ?, ?, ?, ?, ?,?)');
                    $stmt->bind_param('isisssis', $cedula, $usuario, $monto, $rif, $banco, $cond, $codigo, $fecha);
                    $stmt->execute();

                    if ($stmt == true) {
                        // Continue the loop to insert the remaining lines
                        header("Location: info.php?msg1=insert"); // Redirect to info.php upon successful insertion
                    } else {
                        echo "Registro falló. Intenta otra vez!";
                    }
                } else {
                    header("Location: addinfo_admin.php?msg1=insert"); // Redirigir a addinfo_admin si $count es mayor a 0
                    exit;
                }
            }
        }
    }
}
