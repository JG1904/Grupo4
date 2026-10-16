<?php

require_once "conexion.php";

class filtro_todo
{
  private $con;
  private $obj;

  public function __construct()
  {
      $this->obj= new cone();
  }

  public function filtro_todo()
  {
    $filtrocargo = ($_POST['carguito']);
    $this->obj->connect();
    $sqlTrabajadores = "SELECT bateria.id, bateria.tipo, bateria.motivo,bateria.serial1,bateria.marca, bateria.oficina,bateria.estado, bateria.costo, marcabateria.marca, oficinas.nombre,estados.estado FROM bateria INNER JOIN  estados ON bateria.estado = estados.codigo_estado INNER JOIN  oficinas
    ON bateria.oficina = oficinas.id INNER JOIN marcabateria
    ON bateria.marca = marcabateria.id WHERE bateria.oficina = '$filtrocargo'
    UNION
    SELECT corneta.id, corneta.motivo, corneta.tipo, corneta.serial1,corneta.marca, corneta.oficina,corneta.estado, corneta.costo, marcacorneta.marca, oficinas.nombre,estados.estado FROM corneta INNER JOIN  estados ON corneta.estado = estados.codigo_estado INNER JOIN  oficinas
    ON corneta.oficina = oficinas.id INNER JOIN marcacorneta
    ON corneta.marca = marcacorneta.id WHERE corneta.oficina = '$filtrocargo' 
    UNION
    SELECT cpu.id, cpu.motivo,cpu.tipo, cpu.serial1,cpu.marca, cpu.oficina,cpu.estado, cpu.costo,marcacpu.marca, oficinas.nombre,estados.estado FROM cpu INNER JOIN  estados ON cpu.estado = estados.codigo_estado INNER JOIN  oficinas
ON cpu.oficina = oficinas.id INNER JOIN marcacpu
ON cpu.marca = marcacpu.id WHERE cpu.oficina = '$filtrocargo'
UNION
SELECT impre.id, impre.motivo,impre.tipo, impre.serial1, impre.marca, impre.oficina,impre.estado, impre.costo, marcaimpre.marca, oficinas.nombre,estados.estado FROM impre INNER JOIN  estados ON impre.estado = estados.codigo_estado INNER JOIN  oficinas
    ON impre.oficina = oficinas.id INNER JOIN marcaimpre
    ON impre.marca = marcaimpre.id WHERE impre.oficina = '$filtrocargo'
    UNION
SELECT laptop.id, laptop.tipo,laptop.motivo,laptop.serial1,laptop.marca, laptop.oficina,laptop.estado, laptop.costo, marcalaptop.marca, oficinas.nombre,estados.estado FROM laptop INNER JOIN  estados ON laptop.estado = estados.codigo_estado INNER JOIN  oficinas
ON laptop.oficina = oficinas.id INNER JOIN marcalaptop
ON laptop.marca = marcalaptop.id WHERE laptop.oficina = '$filtrocargo'
UNION
SELECT mikrotik.id, mikrotik.motivo, mikrotik.motivo,mikrotik.serial1, mikrotik.marca, mikrotik.oficina,mikrotik.estado, mikrotik.costo, marcamikrotik.marca, oficinas.nombre,estados.estado FROM mikrotik INNER JOIN  estados ON mikrotik.estado = estados.codigo_estado INNER JOIN  oficinas
    ON mikrotik.oficina = oficinas.id INNER JOIN marcamikrotik
    ON mikrotik.marca = marcamikrotik.id WHERE mikrotik.marca = '$filtrocargo'
    UNION
    SELECT modem.id, MODEM.TIPO, modem.motivo, modem.serial1, modem.marca, modem.oficina,modem.estado, modem.costo, marcamodem.marca, oficinas.nombre,estados.estado FROM modem INNER JOIN  estados ON modem.estado = estados.codigo_estado INNER JOIN  oficinas
ON modem.oficina = oficinas.id INNER JOIN marcamodem
ON modem.marca = marcamodem.id WHERE modem.oficina = '$filtrocargo'
UNION
SELECT monitor.id, monitor.tipo, monitor.motivo,monitor.serial1, monitor.marca, monitor.oficina,monitor.estado, monitor.costo, marcamonitor.marca, oficinas.nombre,estados.estado FROM monitor INNER JOIN  estados ON monitor.estado = estados.codigo_estado INNER JOIN  oficinas
ON monitor.oficina = oficinas.id INNER JOIN marcamonitor
ON monitor.marca = marcamonitor.id WHERE monitor.oficina = '$filtrocargo'
UNION
SELECT mouse.id, mouse.tipo, mouse.motivo, mouse.serial1, mouse.marca, mouse.oficina,mouse.estado, mouse.costo, marcamouse.marca, oficinas.nombre,estados.estado FROM mouse INNER JOIN  estados ON mouse.estado = estados.codigo_estado INNER JOIN  oficinas
    ON mouse.oficina = oficinas.id INNER JOIN marcamouse
    ON mouse.marca = marcamouse.id WHERE mouse.oficina = '$filtrocargo'
UNION
SELECT patchpanel.id, patchpanel.tipo,patchpanel.motivo, patchpanel.serial1,patchpanel.marca, patchpanel.oficina,patchpanel.estado, patchpanel.costo, marcapatchpanel.marca, oficinas.nombre,estados.estado FROM patchpanel INNER JOIN  estados ON patchpanel.estado = estados.codigo_estado INNER JOIN  oficinas
ON patchpanel.oficina = oficinas.id INNER JOIN marcapatchpanel
ON patchpanel.marca = marcapatchpanel.id WHERE patchpanel.oficina = '$filtrocargo'
UNION
SELECT router.id, router.tipo, router.motivo, router.serial1, router.marca, router.oficina,router.estado, router.costo, marcarouter.marca, oficinas.nombre,estados.estado FROM router INNER JOIN  estados ON router.estado = estados.codigo_estado INNER JOIN  oficinas
ON router.oficina = oficinas.id INNER JOIN marcarouter
ON router.marca = marcarouter.id WHERE router.oficina = '$filtrocargo'
UNION
SELECT switch.id, switch.tipo,switch.motivo,switch.serial1, switch.marca, switch.oficina,switch.estado, switch.costo, marcaswitch.marca, oficinas.nombre,estados.estado FROM switch INNER JOIN  estados ON switch.estado = estados.codigo_estado INNER JOIN  oficinas
ON switch.oficina = oficinas.id INNER JOIN marcaswitch
ON switch.marca = marcaswitch.id WHERE switch.oficina = '$filtrocargo'
UNION
SELECT teclado.id, teclado.tipo,teclado.motivo, teclado.serial1, teclado.marca, teclado.oficina,teclado.estado, teclado.costo, marcateclado.marca, oficinas.nombre,estados.estado FROM teclado INNER JOIN  estados ON teclado.estado = estados.codigo_estado INNER JOIN  oficinas
ON teclado.oficina = oficinas.id INNER JOIN marcateclado
ON teclado.marca = marcateclado.id WHERE teclado.oficina = '$filtrocargo'
UNION
SELECT ups.id, ups.tipo, ups.motivo, ups.serial1, ups.marca, ups.oficina,ups.estado, ups.costo, marcaups.marca, oficinas.nombre,estados.estado FROM ups INNER JOIN  estados ON ups.estado = estados.codigo_estado INNER JOIN  oficinas
ON ups.oficina = oficinas.id INNER JOIN marcaups
ON ups.marca = marcaups.id WHERE ups.oficina = '$filtrocargo'
UNION
SELECT videobeam.id, videobeam.tipo,videobeam.motivo,videobeam.serial1,videobeam.marca, videobeam.oficina,videobeam.estado, videobeam.costo, marcavideobeam.marca, oficinas.nombre,estados.estado FROM videobeam INNER JOIN  estados ON videobeam.estado = estados.codigo_estado INNER JOIN  oficinas
    ON videobeam.oficina = oficinas.id INNER JOIN marcavideobeam
    ON videobeam.marca = marcavideobeam.id WHERE videobeam.oficina = '$filtrocargo'
    ORDER BY oficina";
         $result = $this->obj->select($sqlTrabajadores);
         if ($result->num_rows > 0) {
           $data = array();
           while ($row = $this->obj->siguiente($result)) {
                  $data[] = $row;
           }
           $this->obj->cerrar();
          return $data;
           }else
           {  echo "No hay registros encontrados";
           }
  }
}
?>