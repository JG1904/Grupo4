
<?php

require_once "conexion.php";

class monitor
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function monitor()
  {
    $this->obj->connect();
      $query = "SELECT monitor.id, monitor.motivo, monitor.serial1, monitor.marca, monitor.oficina,monitor.estado, monitor.costo, marcamonitor.marca, oficinas.nombre, estados.estado FROM monitor INNER JOIN oficinas
      ON monitor.oficina = oficinas.id INNER JOIN marcamonitor ON monitor.marca = marcamonitor.id INNER JOIN  estados ON monitor.estado = estados.codigo_estado ORDER BY marcamonitor.marca ASC";
          $result = $this->obj->select($query);
          if ($result->num_rows > 0) {
            $data = array();
            while ($row = $this->obj->siguiente($result)) {
                   $data[] = $row;
            }
            
           return $data;
            }else
            {  $alerta1 = "<script>swal('No hay registros encontrados');</script>";
               echo $alerta1;
            }
  }
}
?>