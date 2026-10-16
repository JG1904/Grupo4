

<?php

require_once "conexion.php";

class marcahdd
{
    private $con;
    private $obj;

    public function __construct()
    {
        $this->obj = new cone();
    }

    public function marcahdd()
    {
        $this->obj->connect();
        $query = "SELECT * FROM marcahdd  INNER JOIN  estados ON marcahdd.estado = estados.codigo_estado ORDER BY marca ASC";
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