<?php

require_once "conexion.php";

class actualizar_modelomaquinaria
{
  private $con;
  
  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_modelomaquinaria($postData)
  {
    $id = $postData['id'] ?? '';
    $modelo_maquinaria = trim($postData['modelo_maquinaria'] ?? '');

    if (!empty($id) && !empty($modelo_maquinaria)) {

      $sql_check = "SELECT id FROM modelo_maquinaria WHERE modelo_maquinaria = $1 AND id != $2";
      $resultset_1 = pg_query_params($this->con, $sql_check, array($modelo_maquinaria, $id));
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if($count == 0){
      
        $query = "UPDATE modelo_maquinaria SET modelo_maquinaria = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($modelo_maquinaria, $id));

        if ($result) {
          echo "<script> window.location = 'modelomaquinaria_admin.php?msg2=update';</script>";
          exit();
        } else {
          echo "Actualización falló. Intenta otra vez!";
        }
    
      } else {
        echo "<script> window.location = 'editmodelomaquinaria_admin.php?editId=" . $id . "&error=duplicado';</script>";
        exit();
      }

    } else {
      echo "<script> window.location = 'modelomaquinaria_admin.php?msg2=danger';</script>";
    }
  }
}
?>