<?php

require_once "conexion.php";

class filtro_tecladooficina
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_tecladooficina()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT teclado.id, teclado.motivo, teclado.serial1, teclado.marca, teclado.oficina,teclado.estado, teclado.costo, marcateclado.marca, oficinas.nombre,estados.estado FROM teclado INNER JOIN  estados ON teclado.estado = estados.codigo_estado INNER JOIN  oficinas
      ON teclado.oficina = oficinas.id INNER JOIN marcateclado
      ON teclado.marca = marcateclado.id WHERE teclado.oficina = '$filtrocargo' ORDER BY teclado.oficina");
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