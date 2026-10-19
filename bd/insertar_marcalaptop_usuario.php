<?php

require_once "conexion.php";

class insertar_marcalaptop_usuario
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }


  public function insertar_marcalaptop_usuario()
  {
    $this->__construct();
    $marca = $this->con->real_escape_string($_POST['marca']);
    $estado = $this->con->real_escape_string($_POST['sta']);
    if (!empty($marca)) 
    {
     $resultset_1 = $this->con->query("select * from marcalaptop where marca='".$marca."' ");
    $count = mysqli_num_rows($resultset_1);
    if($count == 0){
    $stmt = $this->con->prepare('INSERT INTO marcalaptop(marca,estado)
     VALUES(?,?)');
     $stmt->bind_param('si',$marca,$estado);
     $stmt->execute();

    if ($stmt==true) 
    {
        $this->con->close();
      header("Location:marcalaptop_usuario.php?msg1=insert");
    }
    else
    {
      echo "Registro falló. Intenta otra vez!";
    }
  }else{
    header("Location:addmarcalaptop_usuario.php?msg1=insert");
   }
   
}
}
}

?>