<?php

require_once "conexion.php";

class insertar_oficinas_usuario
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }


  public function insertar_oficinas_usuario()
  {
    $this->__construct();
    $nombre = $this->con->real_escape_string($_POST['nombre']);
    $numero = $this->con->real_escape_string($_POST['numero']);
    $personal = $this->con->real_escape_string($_POST['personal']);
    $estado = $this->con->real_escape_string($_POST['sta']);
    if (!empty($nombre)) 
    {
     $resultset_1 = $this->con->query("select * from oficinas where nombre='".$nombre."' ");
    $count = mysqli_num_rows($resultset_1);
    $resultset_2 = $this->con->query("select * from oficinas where numero='".$numero."' ");
    $count2 = mysqli_num_rows($resultset_2);
    if($count == 0 && $count2 == 0){
    $stmt = $this->con->prepare('INSERT INTO oficinas(nombre,numero,personal,estado)
     VALUES(?,?,?,?)');
     $stmt->bind_param('siii',$nombre,$numero, $personal, $estado);
     $stmt->execute();

    if ($stmt==true) 
    {
        $this->con->close();
      header("Location:oficinas_usuario.php?msg1=insert");
    }
    else
    {
      echo "Registro falló. Intenta otra vez!";
    }
  }else{
    header("Location:addoficinas_usuario.php?msg1=insert");
   }
   
}
}
}

?>