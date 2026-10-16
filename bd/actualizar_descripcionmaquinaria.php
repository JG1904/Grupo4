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
    $id = $_POST['id'] ?? '';
    $descripcion_maquinaria = $_POST['descripcion_maquinaria'] ?? '';

    if (!empty($id) && !empty($postData)) {

      $descripcion_limpia = pg_escape_string($this->con, $descripcion_maquinaria);
      $id_limpio = pg_escape_string($this->con, $id);

      $sql_check = "SELECT * FROM descripcion_maquinaria WHERE descripcion_maquinaria = '$descripcion_limpia' AND id != '$id_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if($count == 0){
      
        $query = "UPDATE descripcion_maquinaria SET descripcion_maquinaria = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($descripcion_maquinaria, $id));

        if ($result) {

          $alerta1 = "<script> window.location = 'descripcionmaquinaria_admin.php?msg2=update';</script>";
          echo $alerta1;
          exit();

        } else {

          echo "Actualización falló. Intenta otra vez!";
        }
    
    } else {

        echo "<script> window.location = 'adddescripcionmaquinaria_admin.php?msg3=danger';</script>";

      }
    } else {

      echo "<script> window.location = 'descripcionmaquinaria_admin.php?msg3=danger';</script>";
    
    }
    
  }

}
?>