<?php

require_once "conexion.php";

class filtro_switchoficina
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_switchoficina()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT switch.id, switch.motivo, switch.serial1,switch.marca, switch.oficina,switch.estado, switch.costo, marcaswitch.marca, oficinas.nombre,estados.estado FROM switch INNER JOIN  estados ON switch.estado = estados.codigo_estado INNER JOIN  oficinas
      ON switch.oficina = oficinas.id INNER JOIN marcaswitch
      ON switch.marca = marcaswitch.id WHERE switch.oficina = '$filtrocargo' ORDER BY switch.oficina");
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