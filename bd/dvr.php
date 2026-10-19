
<?php

require_once "conexion.php";

class dvr
{
  private $con;
  private $obj;

  public function __construct()
  {
    $this->obj = new cone();
  }

  public function dvr()
  {
    $this->obj->connect();
    $query = "SELECT dvr.id, dvr.motivo, dvr.serial1, dvr.camara,dvr.costocamara, dvr.marca, dvr.oficina,dvr.estado, dvr.costo, marcadvr.marca, oficinas.nombre, estados.estado FROM dvr INNER JOIN oficinas
      ON dvr.oficina = oficinas.id INNER JOIN marcadvr ON dvr.marca = marcadvr.id INNER JOIN  estados ON dvr.estado = estados.codigo_estado ORDER BY marcadvr.marca ASC";
    $result = $this->obj->select($query);
    if ($result->num_rows > 0) {
      $data = array();
      while ($row = $this->obj->siguiente($result)) {
        $data[] = $row;
      }

      return $data;
    } else {
      $alerta1 = "<script>swal('No hay registros encontrados');</script>";
      echo $alerta1;
    }
  }
}
?>
