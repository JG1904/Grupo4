<?php

require_once "conexion.php";

class actualizar_dvr
{
  private $con;


  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_dvr($postData)
  {
    $this->__construct();
    $cargo = $this->con->real_escape_string($_POST['marca']);
    $oficina = $this->con->real_escape_string($_POST['oficina']);
    $sta = $this->con->real_escape_string($_POST['estado']);
    $serial = $this->con->real_escape_string($_POST['serial']);
    $id = $this->con->real_escape_string($_POST['id']);
    $costo = $this->con->real_escape_string($_POST['costo']);
    $motivo = $this->con->real_escape_string($_POST['motivo']);
    $camara = $this->con->real_escape_string($_POST['camara']);
    $costocamara = $this->con->real_escape_string($_POST['costocamara']);
    if (!empty($id) && !empty($postData)) {
      $resultset_1 = $this->con->query("select * from dvr WHERE marca='" . $cargo . "' AND TRIM(serial1) <> '' AND serial1='" . $serial . "'");
      $count = mysqli_num_rows($resultset_1);
      if ($count == 0) {
        $stmt = $this->con->prepare("UPDATE dvr SET marca = ?,oficina=?, estado = ?,serial1=?,costo=?,motivo=?,camara=?,costocamara=? WHERE id = ?");
        $stmt->bind_param('iiisisiii', $cargo, $oficina, $sta, $serial, $costo, $motivo, $camara, $costocamara, $id);
        $stmt->execute();
        if ($stmt == true) {
          $this->con->close();
          $alerta1 = "<script> window.location = 'dvr_admin.php?msg2=update';</script>";
          echo $alerta1;
        }
      }
      if ($count == 1) {
        $stmt = $this->con->prepare("UPDATE dvr SET estado = ?,costo=?,motivo=?,oficina=?,camara=?,costocamara=? WHERE id = ?");
        $stmt->bind_param('iisiiii', $sta, $costo, $motivo, $oficina, $camara, $costocamara, $id);
        $stmt->execute();
        if ($stmt == true) {
          $this->con->close();
          $alerta1 = "<script> window.location = 'dvr_admin.php?msg4=update';</script>";
          echo $alerta1;
        }
      }
    }
  }
}
