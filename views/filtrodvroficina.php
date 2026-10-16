<?php
sleep(1);
include "../bd/filtro_dvroficina.php";
$deliveryObj = new filtro_dvroficina();
?>
<table class="table table-striped mt32 customers-list">
  <thead>
    <tr>
      <th>Marca </th>
      <th>Operatividad</th>
      <th>Serial</th>
      <th>Oficina</th>
      <th>N° de cámaras</th>
      <th>Costo del DVR en dólares ($)</th>
      <th>Costó de cámaras en dólares ($)</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $i = 1;
    $deliverys = $deliveryObj->filtro_dvroficina();
    foreach ((array) $deliverys as $delivery) {
    ?>
      <tr>
        <td><?php echo $delivery['marca'] ?></td>
        <td>
          <?php
          echo $delivery['estado'];
          if ($delivery['estado'] === 'Inactivo') {
            echo ' ' . '(' . $delivery['motivo'] . ')';
          }
          ?>
        </td>
        <td><?php echo $delivery['serial1'] ?></td>
        <td><?php echo $delivery['nombre'] ?></td>
        <td><?php echo $delivery['camara'] ?></td>
        <td><?php echo $delivery['costo'] . '$' ?></td>
        <td><?php echo $delivery['costocamara'] . '$' ?></td>
      </tr>
    <?php } ?>
  </tbody>
</table>