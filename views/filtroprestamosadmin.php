<?php
sleep(1);
include "../bd/filtrotablaprestamos.php";
$deliveryObj = new filtrotablaprestamos();
?>

<table class="table table-striped mt32 customers-list" id="testTable">
    <thead>
    <tr>
    <th onclick="sortTable(0)">Cédula </th>
                  <th onclick="sortTable(1)">Nombre</th>
                  <th onclick="sortTable(2)">Monto</th>
                  <th onclick="sortTable(3)">Condición</th>
                  <th onclick="sortTable(4)">Fecha</th>
      </tr>
    </thead>
    <tbody>
    <?php 
         $i=1;
          $deliverys = $deliveryObj->filtrotablaprestamos(); 
          foreach ((array)$deliverys as $delivery) {
        ?>
                    <td><?php echo $delivery['cedula'] ?></td>
                    <td><?php echo $delivery['nombre'] ?></td>
                    <td><?php echo $delivery['monto'] . ' ' . 'Bs.' ?></td>
                    <td><?php echo $delivery['cond'] ?></td>
                    <td><?php echo $delivery['fecha'] ?></td>
          <td>
        </tr>
        <?php } ?>
    </tbody>
  </table>