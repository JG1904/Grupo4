<?php
sleep(1);
include "../bd/filtro_ahorro.php";
$deliveryObj = new filtro_ahorro();
?>
<table class="table table-striped mt32 customers-list">
    <thead>
      <tr>
      <th onclick="sortTable(0)">Cédula </th>
      <th onclick="sortTable(1)">Nombre</th>
      <th onclick="sortTable(2)">Total afiliado</th>
      <th onclick="sortTable(3)">Fecha</th>
      </tr>
    </thead>
    <tbody>
      <?php 
          $i = 1;
          $deliverys = $deliveryObj->filtro_ahorro(); 
          foreach ((array) $deliverys as $delivery) {
        ?>
        <tr>
        <td><?php echo htmlspecialchars($delivery['cedula']) ?></td>
      <td><?php echo htmlspecialchars($delivery['nombre']) ?></td>
      <td><?php echo htmlspecialchars($delivery['totalafiliado'] . ' Bs.') ?></td>
      <td><?php echo htmlspecialchars($delivery['fecha']) ?></td>
        </tr>
        <?php } ?>
    </tbody>
  </table>