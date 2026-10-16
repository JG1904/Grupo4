<?php

require_once "conexion.php";

class actualizar_televisor
{
  private $con;
  

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_televisor($postData)
  {
    $this->__construct();
    $cargo = $this->con->real_escape_string($_POST['marca']);
    $oficina = $this->con->real_escape_string($_POST['oficina']);
    $sta= $this->con->real_escape_string($_POST['estado']);
    $serial= $this->con->real_escape_string($_POST['serial']);
    $id = $this->con->real_escape_string($_POST['id']);
    $costo = $this->con->real_escape_string($_POST['costo']);
    $motivo = $this->con->real_escape_string($_POST['motivo']);
    if (!empty($id) && !empty($postData))
    {
    $resultset_1 = $this->con->query("select * from televisor WHERE marca='".$cargo."' AND TRIM(serial1) <> '' AND serial1='".$serial."'");
    $count = mysqli_num_rows($resultset_1);
    if($count == 0){
    $stmt = $this->con->prepare("UPDATE televisor SET marca = ?,oficina=?, estado = ?,serial1=?,costo=?,motivo=? WHERE id = ?");
     $stmt->bind_param('iiisisi',$cargo,$oficina,$sta, $serial, $costo, $motivo, $id);
     $stmt->execute();
    if ($stmt==true) 
    {
        $this->con->close();
        $alerta1 = "<script> window.location = 'televisor_admin.php?msg2=update';</script>";
        echo $alerta1;
    }
  }if($count == 1){
      $stmt = $this->con->prepare("UPDATE televisor SET estado = ?,costo=?,motivo=?,oficina=? WHERE id = ?");
      $stmt->bind_param('iisii',$sta,$costo,$motivo,$oficina, $id);
      $stmt->execute();
    if ($stmt==true) 
    {
        $this->con->close();
        $alerta1 = "<script> window.location = 'televisor_admin.php?msg4=update';</script>";
        echo $alerta1;
    }
    
  }         

}
}
}


?>