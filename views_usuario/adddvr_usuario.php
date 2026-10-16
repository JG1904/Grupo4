<?php
include "../bd/insertar_dvr_usuario.php";
include "../bd/oficinas1.php";
include "../bd/marcadvr1.php";
include "../bd/sesion.php";
include "../bd/estado.php";
$a =  new insertar_dvr_usuario();
$d = new sesion();
$b = $d->sesion();
$f = new estado();
$g = new oficinas1();
$h = new marcadvr1();
$error_nombre = '';
$error_oficina = '';
if (isset($_POST['registrar'])) {
    if (empty($_POST["marca"])) {
        $error_nombre = "<p>Ingrese el nombre de la marca</p>";
        $code = 1;
    } else if (empty($_POST["oficina"])) {
        $error_oficina = "<p>Ingrese el nombre de la oficina</p>";
        $code = 1;
    } else {
        $ciudad = $a->insertar_dvr_usuario();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <!-- Basic Page Needs
   ================================================== -->
    <meta charset="utf-8">
    <title>Añadir dvr - CAPUCLA</title>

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
    <script type="text/javascript" src="../js/formulariodvr1.js"></script>
    <script type="text/javascript" src="../js/isnumberkey.js"></script>
    <script type="text/javascript" src="../js/test.js"></script>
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
                            <h1 class="banner-title">DVRs</h1>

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
                    <h3 class="section-sub-title">Añadir dvr</h3>
                </div>
            </div>
            <!--/ Title row end -->
            <div class="container">
                <?php
                if (isset($_GET['msg1']) == "insert") {
                    echo "<div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              El número de serie ingresado ya está asociado con una marca registrada en el sistema
            </div>";
                }
                ?>

                <form action="adddvr_usuario.php" onsubmit="return funcion()" id="formulario" name="formulario" method="POST">
                    <div class="form-group">
                        <label for="nombre">Marca del DVR:</label>
                        <select class="form-control" name="marca">
                            <option value="" selected="true" disabled="disabled">Seleccione</option>
                            <?php
                            $query = $h->marcadvr1();
                            foreach ($query as $valores) :

                                echo '<option  value="' . $valores['id'] . '">' . $valores["marca"] . '</option>';
                            endforeach;
                            ?>
                        </select>
                        <span class="text-danger"><?php echo $error_nombre; ?></span>
                    </div>
                    <div class="form-group">
                        <label for="nombre">Nombre de oficina:</label>
                        <select class="form-control" name="oficina">
                            <option value="" selected="true" disabled="disabled">Seleccione</option>
                            <?php
                            $query = $g->oficinas1();
                            foreach ($query as $valores) :

                                echo '<option  value="' . $valores['id'] . '">' . $valores["nombre"] . '</option>';
                            endforeach;
                            ?>
                        </select>
                        <span class="text-danger"><?php echo $error_oficina; ?></span>
                    </div>
                    <div class="form-group">
                        <label for="">Estatus</label>
                        <select class="form-control" onchange="yesnoCheck(this);" name="sta" id="sta">
                            <?php
                            $query = $f->estado();
                            foreach ($query as $valores) :

                                echo '<option  value="' . $valores['codigo_estado'] . '">' . $valores["estado"] . '</option>';
                            endforeach;
                            ?>
                        </select>
                    </div>

                    <div id="ifYes" style="display: none;">
                        <label for="car">Motivo de inactividad/salida</label> <input type="text" class="form-control" id="motivo" name="motivo" /><br />
                    </div>
                    <div class="form-group">
                        <label for="form-control" name="serial">Serial:</label>
                        <input type="text" class="form-control" id="serial" maxlength=50 name="serial" id="serial">
                    </div>
                    <div class="form-group">
                        <label for="form-control">N° de cámaras:</label>
                        <input type="text" class="form-control" id="camara" name="camara" onkeypress="return isNumberKey(event)">
                    </div>
                    <div class="form-group">
                        <label for="form-control">Costo en dólares ($) de las cámaras:</label>
                        <input type="text" class="form-control" id="costocamara" name="costocamara" onkeypress="return isNumberKey(event)">
                    </div>
                    <div class="form-group">
                        <label for="form-control">Costo en dólares ($) de DVR:</label>
                        <input type="text" class="form-control" id="costo" name="costo" onkeypress="return isNumberKey(event)">
                    </div>
                    <div class="form-group">
                        <Center> <input name="registrar" type="submit" class="btn btn-primary" value="Registrar"></Center>
                    </div>

                </form>
            </div>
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
    <script src="plugins/google-map/map.js" defer></script>

    <!-- Template custom -->
    <script src="js/script.js"></script>

    </div><!-- Body inner end -->
</body>

</html>