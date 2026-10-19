<?php

require_once "conexion.php";

class actualizar_marcamaquinaria
{
  private $con;
  
  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_marcamaquinaria($postData)
  {
    $id = $postData['id'] ?? '';
    $marca_maquinaria = trim($postData['marca_maquinaria'] ?? '');

    if (!empty($id) && !empty($marca_maquinaria)) {

      $sql_check = "SELECT id FROM marca_maquinaria WHERE marca_maquinaria = $1 AND id != $2";
      $resultset_1 = pg_query_params($this->con, $sql_check, array($marca_maquinaria, $id));
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if($count == 0){
      
        $query = "UPDATE marca_maquinaria SET marca_maquinaria = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($marca_maquinaria, $id));

        if ($result) {
          echo "<script> window.location = 'marcamaquinaria_admin.php?msg2=update';</script>";
          exit();
        } else {
          echo "Actualización falló. Intenta otra vez!";
        }
    
      } else {
        echo "<script> window.location = 'editmarcamaquinaria_admin.php?editId=" . $id . "&error=duplicado';</script>";
        exit();
      }

    } else {
      echo "<script> window.location = 'marcamaquinaria_admin.php?msg2=danger';</script>";
    }
  }
}
?>