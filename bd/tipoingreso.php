<?php

require_once "conexion.php";

class tipoingreso
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function tipoingreso()
  {
      $query = "SELECT * FROM tipo_ingresos ORDER BY tipo_ingresos ASC";
      $result = pg_query($this->con, $query);
      
      if ($result && pg_num_rows($result) > 0) {

        $data = array();
        while ($row = pg_fetch_assoc($result)) {
               $data[] = $row;
        }

        return $data;
      } else {  
          echo "<script>swal('No hay registros encontrados');</script>";
          return [];
      }
  }
}
?>
