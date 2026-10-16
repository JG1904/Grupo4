<?php

require_once "conexion.php";

class actualizar_corneta_usuario
{
  private $con;
  

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_corneta_usuario($postData)
  {
    $this->__construct();
    $cargo = $this->con->real_escape_string($_POST['marca']);
    $oficina = $this->con->real_escape_string($_POST['oficina']);
    $sta= $this->con->real_escape_string($_POST['estado']);
    $serial= $this->con->real_escape_string($_POST['serial']);
    $id = $this->con->real_escape_string($_POST['id']);
    $cantidad = $this->con->real_escape_string($_POST['cantidad']);
    if (!empty($id) && !empty($postData))
    {
    $resultset_1 = $this->con->query("select * from corneta where marca='".$cargo."' AND serial1='".$serial."'");
    $count = mysqli_num_rows($resultset_1);
    if($count == 0){
    $stmt = $this->con->prepare("UPDATE corneta SET marca = ?,oficina=?, estado = ?,serial1=?,cantidad=? WHERE id = ?");
     $stmt->bind_param('iiisii',$cargo,$oficina,$sta, $serial, $cantidad, $id);
     $stmt->execute();
    if ($stmt==true) 
    {
        $this->con->close();
        $alerta1 = "<script> window.location = 'corneta_usuario.php?msg2=update';</script>";
        echo $alerta1;
    }
  }if($count == 1){
      $stmt = $this->con->prepare("UPDATE corneta SET estado = ?,cantidad=?,serial1=? WHERE id = ?");
      $stmt->bind_param('iisi',$sta,$cantidad,$serial, $id);
      $stmt->execute();
    if ($stmt==true) 
    {
        $this->con->close();
        $alerta1 = "<script> window.location = 'corneta_usuario.php?msg4=update';</script>";
        echo $alerta1;
    }
    
  }         

}
}
}


?>