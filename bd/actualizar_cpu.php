<?php

require_once "conexion.php";

class actualizar_cpu
{
  private $con;
  

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_cpu($postData)
  {
    $this->__construct();
    $cargo = $this->con->real_escape_string($_POST['marca']);
    $oficina = $this->con->real_escape_string($_POST['oficina']);
    $sta= $this->con->real_escape_string($_POST['estado']);
    $id = $this->con->real_escape_string($_POST['id']);
    $costo = $this->con->real_escape_string($_POST['costo']);
    $proc = $this->con->real_escape_string($_POST['proc']);
    $memo= $this->con->real_escape_string($_POST['memo']); 
    $serial = $this->con->real_escape_string($_POST['serial']);
    $ip = $this->con->real_escape_string($_POST['ip']); 
    $windows = $this->con->real_escape_string($_POST['windows']); 
    $motivo = $this->con->real_escape_string($_POST['motivo']); 
    if (!empty($id) && !empty($postData)) 
    {
    $resultset_1 = $this->con->query("select * from cpu  where ip = '".$ip."' AND marca='".$cargo."' AND TRIM(serial1) <> '' AND serial1='".$serial."'");
    $count = mysqli_num_rows($resultset_1);
    if($count == 0){
    $stmt = $this->con->prepare("UPDATE cpu SET marca = ?,oficina=?, estado = ?,costo=?,proce=?,memo=?,windows1=?,serial1=?,ip=?,motivo=? WHERE id = ?");
     $stmt->bind_param('iiiississsi',$cargo,$oficina,$sta, $costo, $proc, $memo,$windows, $serial, $ip,$motivo,$id);
     $stmt->execute();
    if ($stmt==true) 
    {
        $this->con->close();
        $alerta1 = "<script> window.location = 'cpu_admin.php?msg2=update';</script>";
        echo $alerta1;
    }
    
  }      if($count == 1){
    $stmt = $this->con->prepare("UPDATE cpu SET estado = ?,costo=?,proce=?,memo=?,windows1=?,oficina=?,motivo=? WHERE id = ?");
    $stmt->bind_param('iississi',$sta,$costo,$proc,$memo,$windows, $oficina,$motivo,$id);
    $stmt->execute();
  if ($stmt==true) 
  {
      $this->con->close();
      $alerta1 = "<script> window.location = 'cpu_admin.php?msg4=update';</script>";
      echo $alerta1;
  }
  
}         

}
}
}


?>