<?php
require_once "conexion.php";

class insertar_mouse_usuario
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function insertar_mouse_usuario()
  {
    $this->__construct();
    $marca = $this->con->real_escape_string($_POST['marca']);
    $oficina = $this->con->real_escape_string($_POST['oficina']);
    $estado = $this->con->real_escape_string($_POST['sta']);
    $serial = $this->con->real_escape_string($_POST['serial']);
    $costo = $this->con->real_escape_string($_POST['costo']);
    $motivo = $this->con->real_escape_string($_POST['motivo']);
    if (!empty($marca)) 
    {
      $resultset_1 = $this->con->query("select * from mouse WHERE marca='".$marca."' AND TRIM(serial1) <> '' AND serial1='".$serial."'");
      $count = mysqli_num_rows($resultset_1);
      if($count == 0){
    $stmt = $this->con->prepare('INSERT INTO mouse(marca,oficina,estado,serial1,costo,motivo)
     VALUES(?,?,?,?,?,?)');
     $stmt->bind_param('iiisis',$marca,$oficina,$estado,$serial,$costo,$motivo);
     $stmt->execute();

    if ($stmt==true) 
    {
        $this->con->close();
      header("Location:mouse_usuario.php?msg1=insert");
    }
    else
    {
      echo "Registro falló. Intenta otra vez!";
    }
  }else{
    header("Location:addmouse_usuario.php?msg1=insert");
   }
   
}
}
}


?>