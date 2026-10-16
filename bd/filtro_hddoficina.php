<?php

require_once "conexion.php";

class filtro_hddoficina
{
    private $con;
    private $obj;

    public function __construct()
    {
        $this->obj = new cone();
    }

    public function filtro_hddoficina()
    {
        $filtrocargo = ($_POST['carguito']);
        $this->obj->connect();
        $sqlTrabajadores = ("SELECT hdd.id, hdd.motivo, hdd.serial1, hdd.marca, hdd.oficina,hdd.estado, hdd.costo, marcahdd.marca, oficinas.nombre,estados.estado FROM hdd INNER JOIN  estados ON hdd.estado = estados.codigo_estado INNER JOIN  oficinas
      ON hdd.oficina = oficinas.id INNER JOIN marcahdd
      ON hdd.marca = marcahdd.id WHERE hdd.oficina = '$filtrocargo' ORDER BY hdd.oficina");
        $result = $this->obj->select($sqlTrabajadores);
        if ($result->num_rows > 0) {
            $data = array();
            while ($row = $this->obj->siguiente($result)) {
                $data[] = $row;
            }
            $this->obj->cerrar();
            return $data;
        } else {
            echo "No hay registros encontrados";
        }
    }
}
