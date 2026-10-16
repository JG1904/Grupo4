<?php

require_once "conexion.php";

class insertar_usuario
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }


  public function insertar_usuario()
  {
    $this->__construct();
    $cedula = $this->con->real_escape_string($_POST['cedula']);
    $clave = $this->con->real_escape_string($_POST['clave']);
    $rol = $this->con->real_escape_string($_POST['rol']);
    $status = $this->con->real_escape_string($_POST['sta']);
    $regex = "#.*^(?=.{8,20})(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*\W).*$#";
    if (!empty($cedula)) 
    {
    $resultset_1 = $this->con->query("select * from usuario where cedula='".$cedula."' ");
    $count = mysqli_num_rows($resultset_1);
    if($count == 0){
    $stmt = $this->con->prepare('INSERT INTO usuario(cedula, clave, rol,status1)
     VALUES(?,?,?,?)');
     $stmt->bind_param('isii',$cedula,$clave,$rol,$status);
     $stmt->execute();

    if ($stmt==true) 
    {
        $this->con->close();
      header("Location:usuario_admin.php?msg1=insert");
    }
    else
    {
      echo "Registro falló. Intenta otra vez!";
    }
  }else{
    header("Location:addusuario_admin.php?msg1=insert");
   }
   
}
}
}

?>