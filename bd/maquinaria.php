<?php

require_once "conexion.php";

class maquinaria
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function maquinaria()
  {
    $query = "SELECT maquinaria.id, maquinaria.id_descripcion, maquinaria.id_modelo, maquinaria.serial_motor, maquinaria.serial_chasis, maquinaria.placa, maquinaria.id_propiedad, maquinaria.operativa, CASE WHEN maquinaria.foto IS NULL THEN '' ELSE convert_from(maquinaria.foto, 'UTF8') END AS foto, descripcion_maquinaria.descripcion_maquinaria, modelo_maquinaria.modelo_maquinaria, marca_maquinaria.marca_maquinaria, propiedad_maquinaria.propiedad_maquinaria, estado.nombre
    FROM maquinaria INNER JOIN descripcion_maquinaria ON maquinaria.id_descripcion = descripcion_maquinaria.id INNER JOIN propiedad_maquinaria ON maquinaria.id_propiedad = propiedad_maquinaria.id INNER JOIN modelo_maquinaria ON maquinaria.id_modelo = modelo_maquinaria.id INNER JOIN marca_maquinaria ON maquinaria.id_marca = marca_maquinaria.id INNER JOIN estado ON maquinaria.operativa = estado.id
    ORDER BY marca_maquinaria.marca_maquinaria ASC";
    $result = pg_query($this->con, $query);

    if ($result && pg_num_rows($result) > 0) {

      $data = array();
      while ($row = pg_fetch_assoc($result)) {
             $data[] = $row;
      }
      pg_close($this->con);
      return $data;
    } else {
      echo "<script>swal('No hay registros encontrados');</script>";
      return [];
    }
  }
}
?>
