<?php

require_once "conexion.php";

class descripcionmaquinaria1
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function descripcionmaquinaria1()
  {
      $query = "SELECT * FROM descripcion_maquinaria";
      $result = pg_query($this->con, $query);
      
      if ($result && pg_num_rows($result) > 0) {

        $data = array();
        while ($row = pg_fetch_assoc($result)) {
               $data[] = $row;
        }

        pg_close($this->con);
        return $data;
      } else {  
          echo "<script>swal('No hay registros encontrados');</script>";
          return [];
      }
  }
}
?>