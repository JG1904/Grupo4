<?php

require_once "conexion.php";

class filtro_cpuoficina
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_cpuoficina()
  {
    $filtrocargo = ($_POST['carguito']);
      $this->obj->connect();
      $sqlTrabajadores = ("SELECT cpu.id, cpu.motivo,cpu.serial1, cpu.marca, cpu.oficina,cpu.estado, cpu.costo,cpu.proce, cpu.memo, cpu.ip,windows1.nombre_windows, marcacpu.marca, oficinas.nombre,estados.estado FROM cpu INNER JOIN  estados ON cpu.estado = estados.codigo_estado INNER JOIN windows1 ON cpu.windows1 = windows1.id INNER JOIN  oficinas
      ON cpu.oficina = oficinas.id INNER JOIN marcacpu
      ON cpu.marca = marcacpu.id WHERE cpu.oficina = '$filtrocargo' ORDER BY cpu.oficina");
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