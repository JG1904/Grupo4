<?php

require_once "conexion.php";

class filtro_bateria
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_bateria()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT bateria.id, bateria.motivo, bateria.serial1, bateria.marca, bateria.oficina,bateria.estado, bateria.costo, marcabateria.marca, oficinas.nombre,estados.estado FROM bateria INNER JOIN  estados ON bateria.estado = estados.codigo_estado INNER JOIN  oficinas
      ON bateria.oficina = oficinas.id INNER JOIN marcabateria
      ON bateria.marca = marcabateria.id WHERE bateria.marca = '$filtrocargo' ORDER BY bateria.marca");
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