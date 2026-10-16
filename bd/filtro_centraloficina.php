<?php

require_once "conexion.php";

class filtro_centraloficina
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_centraloficina()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT central.id, central.motivo, central.serial1, central.marca, central.oficina,central.estado, central.costo, marcacentral.marca, oficinas.nombre,estados.estado FROM central INNER JOIN  estados ON central.estado = estados.codigo_estado INNER JOIN  oficinas
      ON central.oficina = oficinas.id INNER JOIN marcacentral
      ON central.marca = marcacentral.id WHERE central.oficina = '$filtrocargo' ORDER BY central.oficina");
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