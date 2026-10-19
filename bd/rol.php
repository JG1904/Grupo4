<?php

require_once "conexion.php";

class rol
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function rol()
  {
    $query = "SELECT * FROM roles";
    $result = pg_query($this->con, $query);
    if ($result && pg_num_rows($result) > 0) {
      $data = array();
      while ($row = pg_fetch_assoc($result)) {
             $data[] = $row;
      }

     return $data;
      }else
      {  $alerta1 = "<script>swal('No hay registros encontrados');</script>";
         echo $alerta1;
      }
  }
}
?>