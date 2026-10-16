<?php
include "../bd/sesion.php";
include "../bd/cantidad.php";
$a = new sesion();
$b = $a->sesion();
$c = new cantidad();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <!-- Basic Page Needs
   ================================================== -->
    <meta charset="utf-8">
    <title>Listado de comparación entre reportes - CAPUCLA</title>

    <!-- Mobile Specific Metas
   ================================================== -->
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="Construction Html5 Template">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name=author content="Themefisher">
    <meta name=generator content="Themefisher Constra HTML Template v1.0">

    <!-- Favicon
   ================================================== -->
    <link rel="icon" type="image/png" href="../images/logopal.jpg">

    <!-- CSS
   ================================================== -->
    <!-- Bootstrap -->
    <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
    <!-- Animation -->
    <link rel="stylesheet" href="../plugins/animate-css/animate.css">
    <!-- slick Carousel -->
    <link rel="stylesheet" href="../plugins/slick/slick.css">
    <link rel="stylesheet" href="../plugins/slick/slick-theme.css">
    <!-- Colorbox -->
    <link rel="stylesheet" href="../plugins/colorbox/colorbox.css">
    <!-- Template styles-->
    <link rel="stylesheet" href="../css/style.css">
    <script src="../js/sweetalert.js"></script>
    <script type="text/javascript" src="../js/sorttable.js"></script>
    <script type="text/javascript" src="../js/myinput.js"></script>


</head>

<body>

    <?php
    include 'header.php';
    ?>
    <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/bombero2.jpg)">
        <div class="banner-text">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="banner-heading">
                            <h1 class="banner-title">Nóminas</h1>

                        </div>
                    </div><!-- Col end -->
                </div><!-- Row end -->
            </div><!-- Container end -->
        </div><!-- Banner text end -->
    </div><!-- Banner area end -->

    <section id="main-container" class="main-container pb-4">
        <div class="container">
            <div class="row text-center">
                <div class="col-lg-12">
                    <h3 class="section-sub-title">Comparación de reportes de CAPUCLA </h3>
                </div>
            </div>
            <?php
            if (isset($_GET['msg1']) == "insert") {
                echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Información de reporte agregada exitosamente
            </div>";
            }
            if (isset($_GET['msg2']) == "update") {
                echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Información de reporte actualizada exitosamente
            </div>";
            }
            if (isset($_GET['msg3']) == "warning") {
                echo "<div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              La marca de batería ya fue agregada previamente
            </div>";
            }

            if (isset($_GET['msg4']) == "update") {
                echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              El número de serie ingresado ya está asociado con una marca previamente registrada. Se actualizaron el estado, la oficina y/o el costo
            </div>";
            }
            ?>
            <!--/ Title row end -->
            <br>
            <div class="container">
                <div class="row">
                    <div class="col-md-12 text-center">
                        <form action="reportes1.php" method="post" accept-charset="utf-8">
                            <div class="row">
                                <div class="col">
                                    <div class="col">
                                        <a href="addcantidad_admin.php" class="btn btn-primary" style="float:right;">Añadir información de comparación entre reportes</a>

                                    </div>
                                </div>
                        </form>
                    </div>
                    <div class="col-md-12 text-center mt-5">
                        <span id="loaderFiltro"> </span>
                    </div>



                    <div class="table-responsive resultadoFiltro">
                        <br>
                        <table class="table table-striped mt32 customers-list" id="myTable">
                            <thead>
                                <tr>
                                    <th onclick="sortTable(0)">Fecha de reporte inicial </th>
                                    <th onclick="sortTable(1)">N° inicial de asociados</th>
                                    <th onclick="sortTable(2)">Cantidad en reporte inicial (en Bs.):</th>
                                    <th onclick="sortTable(3)">Cantidad en reporte inicial (en $):</th>
                                    <th onclick="sortTable(4)">Fecha de reporte actual</th>
                                    <th onclick="sortTable(5)">N° actual de asociados</th>
                                    <th onclick="sortTable(6)">Cantidad en reporte actual (en Bs.):</th>
                                    <th onclick="sortTable(7)">Cantidad en reporte actual (en $):</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php

                                $deliverys = $c->cantidad();
                                if (is_array($deliverys) || is_object($deliverys))
                                    foreach ($deliverys as $delivery) {
                                ?>
                                    <tr>
                                        <td><?php echo $delivery['fechaini'] ?></td>
                                        <td><?php echo $delivery['cantini'] ?></td>
                                        <td><?php echo $delivery['dineroini'] . ' ' . 'Bs.'?></td>
                                        <td><?php echo $delivery['dolarini'] . ' ' . '$'?></td>
                                        <td><?php echo $delivery['fechaactual'] ?></td>
                                        <td><?php echo $delivery['cantactual'] ?></td>
                                        <td><?php echo $delivery['dineroactual'] . ' ' . 'Bs.'?></td>
                                        <td><?php echo $delivery['dolaractual'] . ' ' . '$'?></td>
                                        <td>
    <a target="_blank" href="reportescantidad.php?id=<?php echo $delivery['id']; ?>&fechaini=<?php echo $delivery['fechaini']; ?>&cantini=<?php echo $delivery['cantini']; ?>&dineroini=<?php echo $delivery['dineroini']; ?>&dolarini=<?php echo $delivery['dolarini']; ?>&fechaactual=<?php echo $delivery['fechaactual']; ?>&cantactual=<?php echo $delivery['cantactual']; ?>&dineroactual=<?php echo $delivery['dineroactual']; ?>&dolaractual=<?php echo $delivery['dolaractual']; ?>" style="color:green">
        <i class="fas fa-file" title="Reportar" aria-hidden="true"></i>
    </a>
</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div><!-- Container end -->
    </section><!-- Main container end -->
    <br>
    <br>
    <?php
    include('footer.php');
    ?>

    <!-- Javascript Files
     ================================================== -->

    <!-- initialize jQuery Library -->
    <script src="../plugins/jQuery/jquery.min.js"></script>
    <!-- Bootstrap jQuery -->
    <script src="../plugins/bootstrap/bootstrap.min.js" defer></script>
    <!-- Slick Carousel -->
    <script src="../plugins/slick/slick.min.js"></script>
    <script src="../plugins/slick/slick-animation.min.js"></script>
    <!-- Color box -->
    <script src="../plugins/colorbox/jquery.colorbox.js"></script>
    <!-- shuffle v-->
    <script src="../plugins/shuffle/shuffle.min.js" defer></script>
    <!-- Google Map API Key-->
    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyCcABaamniA6OL5YvYSpB3pFMNrXwXnLwU" defer></script>
    <!-- Google Map Plugin-->
    <script src="../plugins/google-map/map.js" defer></script>

    <!-- Template custom -->
    <script src="../js/script.js"></script>

    </div><!-- Body inner end -->
</body>

</html>