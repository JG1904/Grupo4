<?php
sleep(1);
include "../bd/filtrotablacantidad.php";
$deliveryObj = new filtrotablacantidad();
?>

<table class="table table-striped mt32 customers-list" id="testTable">
  <thead>
    <tr>
      <th onclick="sortTable(0)">Fecha de reporte inicial </th>
      <th onclick="sortTable(1)">Número inicial de asociados</th>
      <th onclick="sortTable(2)">Cantidad pagada en reporte inicial (en Bs.):</th>
      <th onclick="sortTable(3)">Fecha de reporte actual</th>
      <th onclick="sortTable(4)">Número actual de asociados</th>
      <th onclick="sortTable(5)">Cantidad pagada en reporte actual (en Bs.):</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $i = 1;
    $deliverys = $deliveryObj->filtrotablacantidad();
    foreach ((array)$deliverys as $delivery) {
    ?>
    <td><?php echo $delivery['fechaini'] ?></td>
      <td><?php echo $delivery['cantini'] ?></td>
      <td><?php echo $delivery['dineroini'] . ' ' . 'Bs.' ?></td>
      <td><?php echo $delivery['fechaactual'] ?></td>
      <td><?php echo $delivery['cantactual'] ?></td>
      <td><?php echo $delivery['dineroactual'] . ' ' . 'Bs.' ?></td>
      <td>
        </tr>
      <?php } ?>
  </tbody>
</table>