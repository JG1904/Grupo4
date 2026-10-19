<?php
sleep(1);
include "../bd/filtro_hddoficina.php";
$deliveryObj = new filtro_hddoficina();
?>
<table class="table table-striped mt32 customers-list">
    <thead>
        <tr>
            <th>Marca </th>
            <th>Operatividad</th>
            <th>Serial</th>
            <th>Oficina</th>
            <th>Costo en dólares ($)</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $i = 1;
        $deliverys = $deliveryObj->filtro_hddoficina();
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
                <td><?php echo $delivery['costo'] . '$' ?></td>
            </tr>
        <?php } ?>
    </tbody>
</table>