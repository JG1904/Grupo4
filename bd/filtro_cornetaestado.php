<?php

require_once "conexion.php";

class filtro_cornetaestado
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_cornetaestado()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT corneta.id, corneta.motivo, corneta.serial1, corneta.marca, corneta.oficina,corneta.estado, corneta.costo, marcacorneta.marca, oficinas.nombre,estados.estado FROM corneta INNER JOIN  estados ON corneta.estado = estados.codigo_estado INNER JOIN  oficinas
      ON corneta.oficina = oficinas.id INNER JOIN marcacorneta
      ON corneta.marca = marcacorneta.id WHERE corneta.estado = '$filtrocargo' ORDER BY corneta.estado");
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