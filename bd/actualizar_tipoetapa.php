<?php

require_once "conexion.php";

class actualizar_tipoetapa
{
  private $con;
  
  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_tipoetapa($postData)
  {
    $id = $_POST['id'] ?? '';
    $tipoetapa = $_POST['tipoetapa'] ?? '';

    if (!empty($id) && !empty($postData)) {

      $tipoetapa_limpia = pg_escape_string($this->con, $tipoetapa);
      $id_limpio = pg_escape_string($this->con, $id);

      $sql_check = "SELECT * FROM tipo_etapa WHERE tipo_etapa = '$tipoetapa_limpia' AND id != '$id_limpio'";
      $resultset_1 = pg_query($this->con, $sql_check);
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if($count == 0){
      
        $query = "UPDATE tipo_etapa SET tipo_etapa = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($tipoetapa_limpia, $id));

        if ($result) {

          $alerta1 = "<script> window.location = 'tipoetapa_admin.php?msg2=update';</script>";
          echo $alerta1;
          exit();

        } else {

          echo "Actualización falló. Intenta otra vez!";
        }
    
    } else {

        echo "<script> window.location = 'addtipoetapa_admin.php?msg3=danger';</script>";

      }
    } else {

      echo "<script> window.location = 'tipoetapa_admin.php?msg3=danger';</script>";
    
    }
    
  }

}
?>