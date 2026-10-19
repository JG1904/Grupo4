<?php

require_once "conexion.php";

class actualizar_marcacorneta
{
  private $con;
  

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_marcacorneta($postData)
  {
    $this->__construct();
    $cargo = $this->con->real_escape_string($_POST['marca']);
    $sta= $this->con->real_escape_string($_POST['sta']);
    $id = $this->con->real_escape_string($_POST['id']);
    if (!empty($id) && !empty($postData)) 
    {
    $resultset_1 = $this->con->query("select * from marcacorneta where marca='".$cargo."' ");
    $count = mysqli_num_rows($resultset_1);
    if($count == 0){
    $stmt = $this->con->prepare("UPDATE marcacorneta SET marca = ?,estado=? WHERE id = ?");
     $stmt->bind_param('sii',$cargo,$sta, $id);
     $stmt->execute();
    if ($stmt==true) 
    {
        $this->con->close();
        $alerta1 = "<script> window.location = 'marcacorneta_admin.php?msg2=update';</script>";
        echo $alerta1;
    }
    
  }           if($count == 1){
    $stmt = $this->con->prepare("UPDATE marcacorneta SET estado = ? WHERE id = ?");
    $stmt->bind_param('ii',$sta,$id);
    $stmt->execute();
        if ($stmt==true) 
  {
    $this->con->close();
    $alerta = "<script> window.location = 'marcacorneta_admin.php?msg4=update';</script>";
    echo $alerta;
        }
}
}
}
}

?>