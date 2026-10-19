
<?php

require_once "conexion.php";

class usuario
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function usuario()
  {
    $query = "SELECT usuarios.cedula, usuarios.clave, usuarios.rol_id, usuarios.estado_id, roles.nombre AS rol_nombre, estado.nombre AS estado_nombre FROM usuarios INNER JOIN estado ON usuarios.estado_id = estado.id INNER JOIN 
    roles ON usuarios.rol_id = roles.id ORDER BY usuarios ASC";
    $result = pg_query($this->con, $query);

    if ($result && pg_num_rows($result) > 0) {

       $data = array();
        while ($row = pg_fetch_assoc($result)) {
               $data[] = $row;
        }

       return $data;
    } else
        {  $alerta1 = "<script>swal('No hay registros encontrados');</script>";
           echo $alerta1;
        }
  }
}
?>