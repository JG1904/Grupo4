<?php

class cone
{
    private $servidor = '127.0.0.1';
    private $username = 'postgres';
    private $password = 'Ingrupo4ca';
    private $database = 'grupo4_db';
    private $puerto = '5432';
    private $con;

    public function connect()
    {
        $cadena_conexion = "host={$this->servidor} port={$this->puerto} dbname={$this->database} user={$this->username} password={$this->password}";
        
        $this->con = pg_connect($cadena_conexion);

        if (!$this->con) {
            die('Error de Conexión a PostgreSQL.');
        }

        return $this->con;
    }
}
?>