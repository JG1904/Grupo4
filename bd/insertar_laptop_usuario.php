<?php

require_once "conexion.php";

class insertar_laptop_usuario{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }


  public function insertar_laptop_usuario()
  {
    $this->__construct();
    $marca = $this->con->real_escape_string($_POST['marca']);
    $oficina = $this->con->real_escape_string($_POST['oficina']);
    $estado = $this->con->real_escape_string($_POST['sta']);
    $costo = $this->con->real_escape_string($_POST['costo']);
    $proc = $this->con->real_escape_string($_POST['proc']);
    $memo = $this->con->real_escape_string($_POST['memo']);
    $serial = $this->con->real_escape_string($_POST['serial']);
    $windows= $this->con->real_escape_string($_POST['windows']);
    $motivo = $this->con->real_escape_string($_POST['motivo']);
    if (!empty($marca)) 
    {
      $resultset_1 = $this->con->query("select * from laptop WHERE marca='".$marca."' AND TRIM(serial1) <> '' AND serial1='".$serial."'");
      $count = mysqli_num_rows($resultset_1);
      if($count == 0){
    $stmt = $this->con->prepare('INSERT INTO laptop(marca,oficina,estado,costo,proce,memo,windows1,serial1,motivo)
     VALUES(?,?,?,?,?,?,?,?,?)');
     $stmt->bind_param('iiiississ',$marca,$oficina,$estado,$costo,$proc,$memo,$windows,$serial,$motivo);
     $stmt->execute();

    if ($stmt==true) 
    {
        $this->con->close();
      header("Location:laptop_usuario.php?msg1=insert");
    }
    else
    {
      echo "Registro falló. Intenta otra vez!";
    }
  }else{
    header("Location:addlaptop_usuario.php?msg1=insert");
   }
   
}
}
}


?>