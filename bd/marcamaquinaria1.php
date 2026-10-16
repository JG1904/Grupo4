

<?php

require_once "conexion.php";

class marcamaquinaria1
{
  private $con;
  private $obj;

  public function __construct()
  {
    $this->obj = new cone();
  }

  public function marcamaquinaria1()
  {
    $this->obj->connect();
    $query = "SELECT * FROM marca_maquinaria WHERE estado = 1 ORDER BY marca_maquinaria ASC";
    $result = $this->obj->select($query);
    if ($result->num_rows > 0) {
      $data = array();
      while ($row = $this->obj->siguiente($result)) {
        $data[] = $row;
      }
      $this->obj->cerrar();
      return $data;
    } else {
      $alerta1 = "<script>swal('No hay registros encontrados');</script>";
      echo $alerta1;
    }
  }
}
?>