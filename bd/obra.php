<?php

require_once "conexion.php";

class obra
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function obra()
  {
    $query = "SELECT obra.id, obra.nombre, obra.cliente_id, obra.fecha_contrato, obra.monto_global, obra.es_publico, obra.tasa, obra.reconversion, obra.res_social_como_gasto, obra.aplica_timbre_fiscal, CASE WHEN obra.foto IS NULL THEN '' ELSE convert_from(obra.foto, 'UTF8') END AS foto, cliente_ingresos AS nombre_cliente,
    (SELECT COUNT(*) FROM obra_proyeccion_version opv WHERE opv.obra_id = obra.id AND opv.es_original = FALSE) AS total_addendums
    FROM obra INNER JOIN cliente_ingresos ON obra.cliente_id = cliente_ingresos.id
    ORDER BY obra.nombre ASC";
    $result = pg_query($this->con, $query);

    if ($result && pg_num_rows($result) > 0) {

      $data = array();
      while ($row = pg_fetch_assoc($result)) {
             $data[] = $row;
      }
      pg_close($this->con);
      return $data;
    } else {
      echo "<script>swal('No hay registros encontrados');</script>";
      return [];
    }
  }
}
?>