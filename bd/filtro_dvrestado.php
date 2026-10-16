<?php

require_once "conexion.php";

class filtro_dvrestado
{
  private $con;
  private $obj;

  public function __construct()
  {
    $this->obj = new cone();
  }

  public function filtro_dvrestado()
  {
    $filtrocargo = ($_POST['carguito']);
    $this->obj->connect();
    $sqlTrabajadores = ("SELECT dvr.id, dvr.motivo, dvr.camara, dvr.costocamara,dvr.serial1, dvr.marca, dvr.oficina,dvr.estado, dvr.costo, marcadvr.marca, oficinas.nombre,estados.estado FROM dvr INNER JOIN  estados ON dvr.estado = estados.codigo_estado INNER JOIN  oficinas
      ON dvr.oficina = oficinas.id INNER JOIN marcadvr
      ON dvr.marca = marcadvr.id WHERE dvr.estado = '$filtrocargo' ORDER BY dvr.estado");
    $result = $this->obj->select($sqlTrabajadores);
    if ($result->num_rows > 0) {
      $data = array();
      while ($row = $this->obj->siguiente($result)) {
        $data[] = $row;
      }
      $this->obj->cerrar();
      return $data;
    } else {
      echo "No hay registros encontrados";
    }
  }
}
