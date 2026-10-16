<?php

require_once "conexion.php";

class filtro_impreoficina
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_impreoficina()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT impre.id, impre.motivo, impre.serial1, impre.marca, impre.oficina,impre.estado, impre.costo, marcaimpre.marca, oficinas.nombre,estados.estado FROM impre INNER JOIN  estados ON impre.estado = estados.codigo_estado INNER JOIN  oficinas
      ON impre.oficina = oficinas.id INNER JOIN marcaimpre
      ON impre.marca = marcaimpre.id WHERE impre.oficina = '$filtrocargo' ORDER BY impre.oficina");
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