<?php

require_once "conexion.php";

class filtro_videobeamestado
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_videobeamestado()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT videobeam.id, videobeam.motivo, videobeam.serial1, videobeam.marca, videobeam.oficina,videobeam.estado, videobeam.costo, marcavideobeam.marca, oficinas.nombre,estados.estado FROM videobeam INNER JOIN  estados ON videobeam.estado = estados.codigo_estado INNER JOIN  oficinas
      ON videobeam.oficina = oficinas.id INNER JOIN marcavideobeam
      ON videobeam.marca = marcavideobeam.id WHERE videobeam.estado = '$filtrocargo' ORDER BY videobeam.estado");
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