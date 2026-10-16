
<?php

require_once "conexion.php";

class router
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function router()
  {
    $this->obj->connect();
      $query = "SELECT router.id, router.motivo, router.serial1, router.marca, router.oficina,router.estado, router.costo, marcarouter.marca, oficinas.nombre, estados.estado  FROM router INNER JOIN oficinas
      ON router.oficina = oficinas.id INNER JOIN marcarouter ON router.marca = marcarouter.id INNER JOIN estados ON router.estado = estados.codigo_estado ORDER BY marcarouter.marca ASC";
          $result = $this->obj->select($query);
          if ($result->num_rows > 0) {
            $data = array();
            while ($row = $this->obj->siguiente($result)) {
                   $data[] = $row;
            }
            
           return $data;
            }else
            {  $alerta1 = "<script>swal('No hay registros encontrados');</script>";
               echo $alerta1;
            }
  }
}
?>