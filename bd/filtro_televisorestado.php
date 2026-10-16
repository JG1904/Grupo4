<?php

require_once "conexion.php";

class filtro_televisorestado
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_televisorestado()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT televisor.id, televisor.motivo, televisor.serial1, televisor.marca, televisor.oficina,televisor.estado, televisor.costo, marcatelevisor.marca, oficinas.nombre,estados.estado FROM televisor INNER JOIN  estados ON televisor.estado = estados.codigo_estado INNER JOIN  oficinas
      ON televisor.oficina = oficinas.id INNER JOIN marcatelevisor
      ON televisor.marca = marcatelevisor.id WHERE televisor.estado = '$filtrocargo' ORDER BY televisor.estado");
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