<?php
require_once "conexion.php";

class funciones
{
    private $con;

    public function __construct()
    {
        $conexion = new cone();
        $this->con = $conexion->connect(); 
    }

    public function Postuser($username, $password = '')
    {
        $username = pg_escape_string($this->con, $username);
        $password = pg_escape_string($this->con, $password);

        $sql = "SELECT * FROM usuarios WHERE cedula = '$username' AND clave = '$password' AND estado_id = 1";
        
        if ($password === '') {
            $sql = "SELECT * FROM usuarios WHERE cedula = '$username' AND estado_id = 1";
        }
      
        $results = pg_query($this->con, $sql);
        
        if (!$results || pg_num_rows($results) == 0) {
            return false;
        }
        
        $user = pg_fetch_assoc($results);
        
        if (isset($user['rol_id'])) {
            $user['rolName'] = $user['rol_id'];
            $user['rol'] = $user['rol_id'];
        }

        return $user;
    }
}
?>