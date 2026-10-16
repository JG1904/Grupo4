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
    $id = $_POST['id'] ?? '';
    $modelo_maquinaria = $_POST['modelo_maquinaria'] ?? '';

    if (!empty($id) && !empty($postData)) {

      $modelo_limpio = pg_escape_string($this->con, $modelo_maquinaria);
      $id_limpio = pg_escape_string($this->con, $id);

      $sql_check = "SELECT * FROM modelo_maquinaria WHERE modelo_maquinaria = '$modelo_limpio' AND id != '$id_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if($count == 0){
      
        $query = "UPDATE modelo_maquinaria SET modelo_maquinaria = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($modelo_maquinaria, $id));

        if ($result) {

          $alerta1 = "<script> window.location = 'modelomaquinaria_admin.php?msg2=update';</script>";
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