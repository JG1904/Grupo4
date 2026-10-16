<?php

require_once "conexion.php";

class filtro_mouseoficina
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_mouseoficina()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT mouse.id, mouse.motivo, mouse.serial1, mouse.marca, mouse.oficina,mouse.estado, mouse.costo, marcamouse.marca, oficinas.nombre,estados.estado FROM mouse INNER JOIN  estados ON mouse.estado = estados.codigo_estado INNER JOIN  oficinas
      ON mouse.oficina = oficinas.id INNER JOIN marcamouse
      ON mouse.marca = marcamouse.id WHERE mouse.oficina = '$filtrocargo' ORDER BY mouse.oficina");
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