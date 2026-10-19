<?php

require_once "conexion.php";

class actualizar_tipogasto
{
  private $con;
  
  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_tipogasto($postData)
  {
    $id = $postData['id'] ?? '';
    $tipogasto = trim($postData['tipo_gasto'] ?? '');

    if (!empty($id) && !empty($tipogasto)) {

      $sql_check = "SELECT id FROM tipo_gasto WHERE tipo_gasto = $1 AND id != $2";
      $resultset_1 = pg_query_params($this->con, $sql_check, array($tipogasto, $id));
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {
      
        $query = "UPDATE tipo_gasto SET tipo_gasto = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($tipogasto, $id));

        if ($result) {
          echo "<script> window.location = 'tipogasto_admin.php?msg2=update';</script>";
          exit();
        } else {
          echo "Actualización falló. Intenta otra vez!";
        }
    
      } else {
        echo "<script> window.location = 'edittipogasto_admin.php?editId=" . $id . "&error=duplicado';</script>";
        exit();
      }

    } else {
      echo "<script> window.location = 'tipogasto_admin.php?msg2=danger';</script>";
    }
  }
}
?>