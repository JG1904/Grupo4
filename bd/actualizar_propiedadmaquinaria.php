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
    $id = $_POST['id'] ?? '';
    $propiedad_maquinaria = $_POST['propiedad_maquinaria'] ?? '';

    if (!empty($id) && !empty($postData)) {

      $propiedad_limpia = pg_escape_string($this->con, $propiedad_maquinaria);
      $id_limpio = pg_escape_string($this->con, $id);

      $sql_check = "SELECT * FROM propiedad_maquinaria WHERE propiedad_maquinaria = '$propiedad_limpia' AND id != '$id_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if($count == 0){
      
        $query = "UPDATE propiedad_maquinaria SET propiedad_maquinaria = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($propiedad_maquinaria, $id));

        if ($result) {

          $alerta1 = "<script> window.location = 'propiedadmaquinaria_admin.php?msg2=update';</script>";
          echo $alerta1;
          exit();

        } else {

          echo "Actualización falló. Intenta otra vez!";
        }
    
    } else {

        echo "<script> window.location = 'addmodelomaquinaria_admin.php?msg3=danger';</script>";

      }
    } else {

      echo "<script> window.location = 'modelomaquinaria_admin.php?msg3=danger';</script>";
    
    }
    
  }

}
?>