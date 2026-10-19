<?php

require_once "conexion.php";

class insertar_cantidad
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }


  public function insertar_cantidad()
  {
    $this->__construct();
    $fechaini = $this->con->real_escape_string($_POST['fechaini']);
    $cantini = $this->con->real_escape_string($_POST['cantini']);
    $dineroini = $this->con->real_escape_string($_POST['dineroini']);
    $fechaactual = $this->con->real_escape_string($_POST['fechaactual']);
    $cantactual = $this->con->real_escape_string($_POST['cantactual']);
    $dineroactual = $this->con->real_escape_string($_POST['dineroactual']);
    $dineroini_usd = $this->con->real_escape_string($_POST['dineroini_usd']);
    $dineroactual_usd = $this->con->real_escape_string($_POST['dineroactual_usd']);


    $stmt = $this->con->prepare('INSERT INTO cantidad(fechaini,cantini,dineroini,fechaactual,cantactual,dineroactual,dolarini,dolaractual) VALUES(?,?,?,?,?,?,?,?)');
    $stmt->bind_param('sidsiddd', $fechaini, $cantini, $dineroini, $fechaactual, $cantactual, $dineroactual, $dineroini_usd,$dineroactual_usd);
    $stmt->execute();

    if ($stmt == true) {
      $this->con->close();
      header("Location:cantidad_admin.php?msg1=insert");
    } else {
      echo "Registro falló. Intenta otra vez!";
    }
  }
}
