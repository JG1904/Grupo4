<?php
sleep(1);
include "../bd/filtro_cpuoficina.php";
$deliveryObj = new filtro_cpuoficina();
?>
<table class="table table-striped mt32 customers-list">
    <thead>
      <tr>
      <th >Marca </th>
        <th>Tamaño de procesador</th>
        <th>Capacidad de memoria</th>
        <th>Versión de Windows</th>
        <th>Dirección IP</th>
        <th>Operatividad</th>
        <th>Serial</th>
        <th>Oficina</th>
      </tr>
    </thead>
    <tbody>
      <?php 
          $i = 1;
          $deliverys = $deliveryObj->filtro_cpuoficina(); 
          foreach ((array) $deliverys as $delivery) {
        ?>
        <tr>
        <td><?php echo $delivery['marca'] ?></td>
         <td><?php echo $delivery['proce'] ?></td>
         <td><?php echo $delivery['memo'] ?></td>
         <td><?php echo $delivery['nombre_windows'] ?></td>
         <td><?php echo $delivery['ip'] ?></td>     
         <td>
            <?php 
            echo $delivery['estado'];
            if ($delivery['estado'] === 'Inactivo') {
                echo ' '.'(' . $delivery['motivo'] .')';
            }
            ?>
        </td>
         <td><?php echo $delivery['serial1'] ?></td>
         <td><?php echo $delivery['nombre'] ?></td>
        </tr>
        <?php } ?>
    </tbody>
  </table>