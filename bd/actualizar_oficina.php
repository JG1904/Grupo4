<?php

require_once "conexion.php";

class actualizar_oficina
{
  private $con;
  

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_oficina($postData)
  {
    $this->__construct();
    $cargo = $this->con->real_escape_string($_POST['nombre']);
    $numero = $this->con->real_escape_string($_POST['numero']);
    $personal = $this->con->real_escape_string($_POST['personal']);
    $sta= $this->con->real_escape_string($_POST['sta']);
    $id = $this->con->real_escape_string($_POST['id']);
    if (!empty($id) && !empty($postData)) 
    {
    $resultset_1 = $this->con->query("select * from oficinas where nombre='".$cargo."' ");
    $count = mysqli_num_rows($resultset_1);
    $resultset_2 = $this->con->query("select * from oficinas where numero='".$numero."' ");
    $count2 = mysqli_num_rows($resultset_2);
          if($count == 1 AND $count2 == 0){
    $stmt = $this->con->prepare("UPDATE oficinas SET numero=?,personal = ?,estado=? WHERE id = ?");
    $stmt->bind_param('iiii',$numero,$personal,$sta,$id);
    $stmt->execute();
        if ($stmt==true) 
  {
    $this->con->close();
    $alerta = "<script> window.location = 'oficinas_admin.php?msg3=update';</script>";
    echo $alerta;
        }
} if($count2==1 AND $count==0){
  $stmt = $this->con->prepare("UPDATE oficinas SET nombre=?,personal = ?,estado=? WHERE id = ?");
  $stmt->bind_param('siii',$cargo,$personal,$sta,$id);
  $stmt->execute();
      if ($stmt==true) 
{
  $this->con->close();
  $alerta = "<script> window.location = 'oficinas_admin.php?msg4=update';</script>";
  echo $alerta;
      }
}
if($count2==1 AND $count==1){
  $stmt = $this->con->prepare("UPDATE oficinas SET personal = ?,estado=? WHERE id = ?");
  $stmt->bind_param('iii',$personal,$sta,$id);
  $stmt->execute();
      if ($stmt==true) 
{
  $this->con->close();
  $alerta = "<script> window.location = 'oficinas_admin.php?msg5=update';</script>";
  echo $alerta;
      }
}

}
}
}

?>