<?php

require_once "conexion.php";

class actualizar_cpu_usuario
{
  private $con;
  

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_cpu_usuario($postData)
  {
    $this->__construct();
    $cargo = $this->con->real_escape_string($_POST['marca']);
    $oficina = $this->con->real_escape_string($_POST['oficina']);
    $sta= $this->con->real_escape_string($_POST['estado']);
    $id = $this->con->real_escape_string($_POST['id']);
    $cantidad = $this->con->real_escape_string($_POST['cantidad']);
    $proc = $this->con->real_escape_string($_POST['proc']);
    $memo= $this->con->real_escape_string($_POST['memo']); 
    $serial = $this->con->real_escape_string($_POST['serial']);
    $ip = $this->con->real_escape_string($_POST['ip']); 
    $windows = $this->con->real_escape_string($_POST['windows']); 

    if (!empty($id) && !empty($postData)) 
    {
    $resultset_1 = $this->con->query("select * from cpu where marca='".$cargo."' AND serial1='".$serial."'");
    $count = mysqli_num_rows($resultset_1);
    if($count == 0){
    $stmt = $this->con->prepare("UPDATE cpu SET marca = ?,oficina=?, estado = ?,cantidad=?,proce=?,memo=?,windows1=?,serial1=?,ip=? WHERE id = ?");
     $stmt->bind_param('iiiississi',$cargo,$oficina,$sta, $cantidad, $proc, $memo,$windows,$serial, $ip,$id);
     $stmt->execute();
    if ($stmt==true) 
    {
        $this->con->close();
        $alerta1 = "<script> window.location = 'cpu_usuario.php?msg2=update';</script>";
        echo $alerta1;
    }
    
  }      if($count == 1){
    $stmt = $this->con->prepare("UPDATE cpu SET estado = ?,cantidad=?,proce=?,memo=?,windows1=?,serial1=? WHERE id = ?");
    $stmt->bind_param('iissisi',$sta,$cantidad,$proc,$memo,$windows, $serial,$id);
    $stmt->execute();
  if ($stmt==true) 
  {
      $this->con->close();
      $alerta1 = "<script> window.location = 'cpu_usuario.php?msg4=update';</script>";
      echo $alerta1;
  }
  
}         

}
}
}


?>