<?php

require_once "conexion.php";

class actualizar_tipodeduccion
{
  private $con;
  
  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function actualizar_tipodeduccion($postData)
  {
    $id = $postData['id'] ?? '';
    $tipodeduccion = trim($postData['tipo_deduccion'] ?? '');
    
    $activo = isset($postData['activo']) ? 1 : 0;
    $obra_publica = isset($postData['obra_publica']) ? 1 : 0;

    if (!empty($id) && !empty($tipodeduccion)) {

      $sql_check = "SELECT id FROM tipo_deduccion WHERE tipo_deduccion = $1 AND id != $2";
      $resultset_1 = pg_query_params($this->con, $sql_check, array($tipodeduccion, $id));
      $count = ($resultset_1) ? pg_num_rows($resultset_1) : 0;

      if ($count == 0) {
      
        $query = "UPDATE tipo_deduccion SET tipo_deduccion = $1, activo = $2, aplica_publico = $3 WHERE id = $4";
        $result = pg_query_params($this->con, $query, array($tipodeduccion, $activo, $obra_publica, $id));

        if ($result) {
          echo "<script> window.location = 'tipodeduccion_admin.php?msg2=update';</script>";
          exit();
        } else {
          echo "Actualización falló. Intenta otra vez: " . pg_last_error($this->con);
        }
    
      } else {
        echo "<script> window.location = 'edittipodeduccion_admin.php?editId=" . $id . "&error=duplicado';</script>";
        exit();
      }

    } else {
      echo "<script> window.location = 'tipodeduccion_admin.php?msg2=danger';</script>";
    }
  }
}
?>