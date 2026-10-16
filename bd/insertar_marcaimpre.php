<?php

require_once "conexion.php";

class insertar_marcaimpre
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }


  public function insertar_marcaimpre()
  {
    $this->__construct();
    $marca = $this->con->real_escape_string($_POST['marca']);
    $estado = $this->con->real_escape_string($_POST['sta']);
    if (!empty($marca)) 
    {
     $resultset_1 = $this->con->query("select * from marcaimpre where marca='".$marca."' ");
    $count = mysqli_num_rows($resultset_1);
    if($count == 0){
    $stmt = $this->con->prepare('INSERT INTO marcaimpre(marca,estado)
     VALUES(?,?)');
     $stmt->bind_param('si',$marca,$estado);
     $stmt->execute();

    if ($stmt==true) 
    {
        $this->con->close();
      header("Location:marcaimpre_admin.php?msg1=insert");
    }
    else
    {
      echo "Registro falló. Intenta otra vez!";
    }
  }else{
    header("Location:addmarcaimpre_admin.php?msg1=insert");
   }
   
}
}
}

?>