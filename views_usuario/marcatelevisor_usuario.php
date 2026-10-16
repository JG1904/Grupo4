<?php
include "../bd/sesion.php";
include "../bd/marcatelevisor.php";
$a = new sesion();
$b = $a->sesion();
$c = new marcatelevisor();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <!-- Basic Page Needs
   ================================================== -->
    <meta charset="utf-8">
    <title>Marcas de televisores - CAPUCLA</title>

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
    <script type="text/javascript" src="../js/sorttable.js"></script>
    <script type="text/javascript" src="../js/myinput.js"></script>
    <script type="text/javascript" src="../js/input.js"></script>

</head>

<body>

    <?php
    include 'header1.php';
    ?>
    <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/bombero2.jpg)">
        <div class="banner-text">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="banner-heading">
                            <h1 class="banner-title">Televisores</h1>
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
                    <h3 class="section-sub-title">Marcas de televisores</h3>
                </div>
            </div>
            <?php
            if (isset($_GET['msg1']) == "insert") {
                echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
             Marca de televisor agregada exitosamente
            </div>";
            }
            if (isset($_GET['msg2']) == "update") {
                echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Información de marca de televisor actualizada exitosamente
            </div>";
            }
            if (isset($_GET['msg3']) == "warning") {
                echo "<div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              La marca de televisor ya fue agregada previamente
            </div>";
            }

            if (isset($_GET['msg4']) == "update") {
                echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Marca de televisor ya existente. Solo se actualizó el estado
            </div>";
            }
            ?>
            <!--/ Title row end -->
            <h2>
                <a href="addmarcatelevisor_usuario.php" class="btn btn-primary" style="float:right;">Añadir información de marca de televisor</a>
            </h2>
            <br>
            <br>
            <input type="text" class="form-control search-input" data-table="customers-list" id="myInput" name="myInput" placeholder="Ingrese el nombre de la marca de televisor">
            <br>
            <table class="table table-striped mt32 customers-list" id="myTable">
                <thead>
                    <tr>
                        <!-- <th onclick="sortTable(0)">N°</th> -->
                        <th onclick="sortTable(1)">Nombre de marca</th>
                        <th onclick="sortTable(2)">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <?php
                        $i = 1;
                        $deliverys = $c->marcatelevisor();
                        if (is_array($deliverys) || is_object($deliverys))
                            foreach ($deliverys as $delivery) {
                        ?>
                            <!-- <td><?php echo $i++; ?></td> -->
                            <td><?php echo $delivery['marca'] ?></td>
                            <td><?php echo $delivery['estado'] ?></td>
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
    <!-- shuffle -->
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