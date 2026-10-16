<?php

require_once "conexion.php";

class actualizar_windows_usuario
{
  private $con;
  

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_windows_usuario($postData)
  {
    $this->__construct();
    $cargo = $this->con->real_escape_string($_POST['windows']);
    $sta= $this->con->real_escape_string($_POST['sta']);
    $id = $this->con->real_escape_string($_POST['id']);
    if (!empty($id) && !empty($postData)) 
    {
    $resultset_1 = $this->con->query("select * from windows1 where nombre_windows='".$cargo."' ");
    $count = mysqli_num_rows($resultset_1);
    if($count == 0){
    $stmt = $this->con->prepare("UPDATE windows1 SET nombre_windows = ? WHERE id = ?");
     $stmt->bind_param('si',$cargo, $id);
     $stmt->execute();
    if ($stmt==true) 
    {
        $this->con->close();
        $alerta1 = "<script> window.location = 'windows_usuario.php?msg2=update';</script>";
        echo $alerta1;
    }
    
  }           if($count == 1){
    $stmt = $this->con->prepare("UPDATE windows1 SET estado = ? WHERE id = ?");
    $stmt->bind_param('ii',$sta,$id);
    $stmt->execute();
        if ($stmt==true) 
  {
    $this->con->close();
    $alerta = "<script> window.location = 'windows_usuario.php?msg4=update';</script>";
    echo $alerta;
        }
}
}
}
}

?>