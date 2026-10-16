<?php

require_once "conexion.php";

class filtro_upsoficina
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_upsoficina()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT ups.id, ups.motivo, ups.serial1, ups.marca, ups.oficina,ups.estado, ups.costo, marcaups.marca, oficinas.nombre,estados.estado FROM ups INNER JOIN  estados ON ups.estado = estados.codigo_estado INNER JOIN  oficinas
      ON ups.oficina = oficinas.id INNER JOIN marcaups
      ON ups.marca = marcaups.id WHERE ups.oficina = '$filtrocargo' ORDER BY ups.oficina");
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