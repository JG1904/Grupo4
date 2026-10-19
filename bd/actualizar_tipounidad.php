<?php

require_once "conexion.php";

class actualizar_tipounidad
{
  private $con;
  
  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_tipounidad($postData)
  {
    $id = $postData['id'] ?? '';
    $tipounidad = trim($postData['tipo_unidad'] ?? '');

    if (!empty($id) && !empty($tipounidad)) {

      $sql_check = "SELECT id FROM tipo_unidad WHERE tipo_unidad = $1 AND id != $2";
      $resultset_1 = pg_query_params($this->con, $sql_check, array($tipounidad, $id));
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {
      
        $query = "UPDATE tipo_unidad SET tipo_unidad = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($tipounidad, $id));

        if ($result) {
          echo "<script> window.location = 'tipounidad_admin.php?msg2=update';</script>";
          exit();
        } else {
          echo "Actualización falló. Intenta otra vez!";
        }
    
      } else {
        echo "<script> window.location = 'edittipounidad_admin.php?editId=" . $id . "&error=duplicado';</script>";
        exit();
      }

    } else {
      echo "<script> window.location = 'tipounidad_admin.php?msg2=danger';</script>";
    }
  }
}
?>