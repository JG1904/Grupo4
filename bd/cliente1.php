<?php

require_once "conexion.php";

class cliente1
{
  private $con;

  public function __construct()
  {
    $conexion = new cone();
    $this->con = $conexion->connect();
  }

  public function cliente1($id)
  {
    $result = pg_query_params(
      $this->con,
      "SELECT id, cliente_ingresos, CASE WHEN foto IS NULL THEN '' ELSE convert_from(foto, 'UTF8') END AS foto
       FROM cliente_ingresos
       WHERE id = $1",
      array($id)
    );

    if (!$result) {
      error_log("No se pudo consultar la obra correspondiente: " . pg_last_error($this->con));
      return null;
    }

    return pg_fetch_assoc($result) ?: null;
  }

  }

?>
