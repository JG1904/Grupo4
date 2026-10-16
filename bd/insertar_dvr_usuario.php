<?php

require_once "conexion.php";

class insertar_dvr_usuario
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }


  public function insertar_dvr_usuario()
  {
    $this->__construct();
    $marca = $this->con->real_escape_string($_POST['marca']);
    $oficina = $this->con->real_escape_string($_POST['oficina']);
    $estado = $this->con->real_escape_string($_POST['sta']);
    $serial = $this->con->real_escape_string($_POST['serial']);
    $costo = $this->con->real_escape_string($_POST['costo']);
    $motivo = $this->con->real_escape_string($_POST['motivo']);
    $camara = $this->con->real_escape_string($_POST['camara']);
    $costocamara = $this->con->real_escape_string($_POST['costocamara']);
    if (!empty($marca)) {
      $resultset_1 = $this->con->query("select * from dvr WHERE marca='" . $marca . "' AND TRIM(serial1) <> '' AND serial1='" . $serial . "'");
      $count = mysqli_num_rows($resultset_1);
      if ($count == 0) {
        $stmt = $this->con->prepare('INSERT INTO dvr(marca,oficina,estado,serial1,costo,motivo,camara,costocamara)
     VALUES(?,?,?,?,?,?,?,?)');
        $stmt->bind_param('iiisisii', $marca, $oficina, $estado, $serial, $costo, $motivo, $camara, $costocamara);
        $stmt->execute();

        if ($stmt == true) {
          $this->con->close();
          header("Location:dvr_usuario.php?msg1=insert");
        } else {
          echo "Registro falló. Intenta otra vez!";
        }
      } else {
        header("Location:adddvr_usuario.php?msg1=insert");
      }
    }
  }
}
