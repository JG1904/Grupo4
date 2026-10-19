
<?php

require_once "conexion.php";

class laptop
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function laptop()
  {
    $this->obj->connect();
    $query = "SELECT laptop.id, laptop.motivo,laptop.serial1, laptop.marca, laptop.oficina,laptop.estado, laptop.proce, laptop.memo, laptop.costo, marcalaptop.marca, oficinas.nombre, windows1.nombre_windows, estados.estado  FROM laptop INNER JOIN marcalaptop ON laptop.marca = marcalaptop.id INNER JOIN windows1 ON laptop.windows1 = windows1.id INNER JOIN oficinas ON laptop.oficina = oficinas.id INNER JOIN estados ON laptop.estado= estados.codigo_estado ORDER BY marcalaptop.marca ASC";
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