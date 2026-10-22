<?php

require_once "conexion.php";

class usuario1
{
  private $con;

  public function __construct()
  {
      $conexion = new cone();
      $this->con = $conexion->connect();
  }

  public function usuario1($id)
  {
       if (empty($id) || !is_numeric($id)) {
           return [];
       }

       $id_limpio = pg_escape_string($this->con, $id);
       
       $query = "SELECT * FROM usuarios WHERE cedula = '$id_limpio'";
       $result = pg_query($this->con, $query);
       
       if ($result && pg_num_rows($result) > 0) {
            return pg_fetch_assoc($result);
       } else { 

            return [];
       }
  }
}
?>