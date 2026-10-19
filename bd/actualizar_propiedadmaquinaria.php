<?php

require_once "conexion.php";

class actualizar_propiedadmaquinaria
{
  private $con;
  
  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_propiedadmaquinaria($postData)
  {
    $id = $postData['id'] ?? '';
    $propiedad_maquinaria = trim($postData['propiedad_maquinaria'] ?? '');

    if (!empty($id) && !empty($propiedad_maquinaria)) {

      $sql_check = "SELECT id FROM propiedad_maquinaria WHERE propiedad_maquinaria = $1 AND id != $2";
      $resultset_1 = pg_query_params($this->con, $sql_check, array($propiedad_maquinaria, $id));
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if($count == 0){
      
        $query = "UPDATE propiedad_maquinaria SET propiedad_maquinaria = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($propiedad_maquinaria, $id));

        if ($result) {
          echo "<script> window.location = 'propiedadmaquinaria_admin.php?msg2=update';</script>";
          exit();
        } else {
          echo "Actualización falló. Intenta otra vez!";
        }
    
      } else {
        echo "<script> window.location = 'editpropiedadmaquinaria_admin.php?editId=" . $id . "&error=duplicado';</script>";
        exit();
      }

    } else {
      echo "<script> window.location = 'propiedadmaquinaria_admin.php?msg2=danger';</script>";
    }
  }
}
?>