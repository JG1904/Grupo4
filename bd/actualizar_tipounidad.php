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
    $id = $_POST['id'] ?? '';
    $tipounidad = $_POST['tipounidad'] ?? '';

    if (!empty($id) && !empty($postData)) {

      $tipounidad_limpia = pg_escape_string($this->con, $tipounidad);
      $id_limpio = pg_escape_string($this->con, $id);

      $sql_check = "SELECT * FROM tipo_unidad WHERE tipo_unidad = '$tipounidad_limpia' AND id != '$id_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if($count == 0){
      
        $query = "UPDATE tipo_unidad SET tipo_unidad = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($tipounidad_limpia, $id));

        if ($result) {

          $alerta1 = "<script> window.location = 'tipounidad_admin.php?msg2=update';</script>";
          echo $alerta1;
          exit();

        } else {

          echo "Actualización falló. Intenta otra vez!";
        }
    
    } else {

        echo "<script> window.location = 'addtipounidad_admin.php?msg3=danger';</script>";

      }
    } else {

      echo "<script> window.location = 'tipounidad_admin.php?msg3=danger';</script>";
    
    }
    
  }

}
?>