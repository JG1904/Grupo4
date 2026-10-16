
<?php

require_once "conexion.php";

class cpu
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function cpu()
  {
    $this->obj->connect();
    $query = "SELECT cpu.id, cpu.motivo,cpu.serial1, cpu.marca, cpu.oficina,cpu.estado, cpu.proce, cpu.memo, cpu.ip,cpu.costo, marcacpu.marca, oficinas.nombre, windows1.nombre_windows, estados.estado  FROM cpu INNER JOIN marcacpu ON cpu.marca = marcacpu.id INNER JOIN windows1 ON cpu.windows1 = windows1.id INNER JOIN oficinas ON cpu.oficina = oficinas.id INNER JOIN estados ON cpu.estado= estados.codigo_estado ORDER BY marcacpu.marca ASC";
      $result = $this->obj->select($query);
      if ($result->num_rows > 0) {
        $data = array();
        while ($row = $this->obj->siguiente($result)) {
               $data[] = $row;
        }
        $this->obj->cerrar();
       return $data;
        }else
        {  $alerta1 = "<script>swal('No hay registros encontrados');</script>";
           echo $alerta1;
        }
  }
}
?>