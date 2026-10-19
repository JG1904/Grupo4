
<?php

require_once "conexion.php";

class consulta_teclado
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function consulta_teclado($id)
  {  
    $this->obj->connect();
     $query = "SELECT * FROM teclado  WHERE id = '$id'";
     $result = $this->obj->select($query);
     if ($result->num_rows > 0) {
      $row = $this->obj->siguiente($result);
      $this->obj->cerrar();
     return $row;
      }else
      {  $alerta1 = "<script>swal('No hay registros encontrados');</script>";
         echo $alerta1;
      }
   }
}
?>