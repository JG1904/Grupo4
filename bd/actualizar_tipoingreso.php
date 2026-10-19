<?php

require_once "conexion.php";

class actualizar_tipoingreso
{
  private $con;
  
  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_tipoingreso($postData)
  {
    $id = $postData['id'] ?? '';
    $tipoingreso = trim($postData['tipo_ingreso'] ?? '');

    if (!empty($id) && !empty($tipoingreso)) {

      $sql_check = "SELECT id FROM tipo_ingresos WHERE tipo_ingresos = $1 AND id != $2";
      $resultset_1 = pg_query_params($this->con, $sql_check, array($tipoingreso, $id));
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {
      
        $query = "UPDATE tipo_ingresos SET tipo_ingresos = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($tipoingreso, $id));

        if ($result) {
          echo "<script> window.location = 'tipoingreso_admin.php?msg2=update';</script>";
          exit();
        } else {
          echo "Actualización falló. Intenta otra vez: " . pg_last_error($this->con);
        }
    
      } else {
        echo "<script> window.location = 'edittipoingreso_admin.php?editId=" . $id . "&error=duplicado';</script>";
        exit();
      }

    } else {
      echo "<script> window.location = 'tipoingreso_admin.php?msg2=danger';</script>";
    }
  }
}
?>