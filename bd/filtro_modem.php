<?php

require_once "conexion.php";

class filtro_modem
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_modem()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT modem.id, modem.motivo, modem.serial1,modem.marca, modem.oficina,modem.estado, modem.costo, marcamodem.marca, oficinas.nombre,estados.estado FROM modem INNER JOIN  estados ON modem.estado = estados.codigo_estado INNER JOIN  oficinas
      ON modem.oficina = oficinas.id INNER JOIN marcamodem
      ON modem.marca = marcamodem.id WHERE modem.marca = '$filtrocargo' ORDER BY modem.marca");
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