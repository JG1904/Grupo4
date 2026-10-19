<?php

require_once "conexion.php";

class actualizar_descripcionmaquinaria
{
  private $con;
  
  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_descripcionmaquinaria($postData)
  {
    $id = $postData['id'] ?? '';
    $descripcion_maquinaria = trim($postData['descripcion_maquinaria'] ?? '');

    if (!empty($id) && !empty($descripcion_maquinaria)) {

      $sql_check = "SELECT id FROM descripcion_maquinaria WHERE descripcion_maquinaria = $1 AND id != $2";
      $resultset_1 = pg_query_params($this->con, $sql_check, array($descripcion_maquinaria, $id));
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {
      
        $query = "UPDATE descripcion_maquinaria SET descripcion_maquinaria = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($descripcion_maquinaria, $id));

        if ($result) {
          echo "<script> window.location = 'descripcionmaquinaria_admin.php?msg2=update';</script>";
          exit();
        } else {
          echo "Actualización falló. Intenta otra vez!";
        }
    
      } else {
        echo "<script> window.location = 'editdescripcionmaquinaria_admin.php?editId=" . $id . "&error=duplicado';</script>";
        exit();
      }

    } else {
      echo "<script> window.location = 'descripcionmaquinaria_admin.php?msg2=danger';</script>";
    }
  }
}
?>