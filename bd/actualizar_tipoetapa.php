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
    $id = $postData['id'] ?? '';
    $tipoetapa = trim($postData['tipo_etapa'] ?? '');

    if (!empty($id) && !empty($tipoetapa)) {

      $sql_check = "SELECT id FROM tipo_etapa WHERE tipo_etapa = $1 AND id != $2";
      $resultset_1 = pg_query_params($this->con, $sql_check, array($tipoetapa, $id));
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {
      
        $query = "UPDATE tipo_etapa SET tipo_etapa = $1 WHERE id = $2";
        $result = pg_query_params($this->con, $query, array($tipoetapa, $id));

        if ($result) {
          echo "<script> window.location = 'tipoetapa_admin.php?msg2=update';</script>";
          exit();
        } else {
          echo "Actualización falló. Intenta otra vez!";
        }
    
      } else {
        echo "<script> window.location = 'edittipoetapa_admin.php?editId=" . $id . "&error=duplicado';</script>";
        exit();
      }

    } else {
      echo "<script> window.location = 'tipoetapa_admin.php?msg2=danger';</script>";
    }
  }
}
?>