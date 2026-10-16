<?php

require_once "conexion.php";

class filtro_laptopoficina
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_laptopoficina()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT laptop.id, laptop.motivo,laptop.serial1, laptop.marca, laptop.oficina,laptop.estado, laptop.costo,laptop.proce, laptop.memo, windows1.nombre_windows, marcalaptop.marca, oficinas.nombre,estados.estado FROM laptop INNER JOIN  estados ON laptop.estado = estados.codigo_estado INNER JOIN windows1 ON laptop.windows1 = windows1.id INNER JOIN  oficinas
      ON laptop.oficina = oficinas.id INNER JOIN marcalaptop
      ON laptop.marca = marcalaptop.id WHERE laptop.oficina = '$filtrocargo' ORDER BY laptop.oficina");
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