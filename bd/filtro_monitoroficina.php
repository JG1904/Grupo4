<?php

require_once "conexion.php";

class filtro_monitoroficina
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_monitoroficina()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT monitor.id, monitor.motivo, monitor.serial1, monitor.marca, monitor.oficina,monitor.estado, monitor.costo, marcamonitor.marca, oficinas.nombre,estados.estado FROM monitor INNER JOIN  estados ON monitor.estado = estados.codigo_estado INNER JOIN  oficinas
      ON monitor.oficina = oficinas.id INNER JOIN marcamonitor
      ON monitor.marca = marcamonitor.id WHERE monitor.oficina = '$filtrocargo' ORDER BY monitor.oficina");
         $result = $this->obj->select($sqlTrabajadores);
         if ($result->num_rows > 0) {
           $data = array();
           while ($row = $this->obj->siguiente($result)) {
                  $data[] = $row;
           }
           $this->obj->cerrar();
          return $data;
           }else
           {  echo "No hay registros encontrados";
           }
  }
}
?>