<?php

require_once "conexion.php";

class sesion
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function sesion(){
    session_start();
    if (!isset($_SESSION['user'])) {
      header('Location:../index.php');
      die();
    }
  }
}
?>