<?php
include "../bd/insertar_cantidad.php";

include "../bd/sesion.php";
$a =  new insertar_cantidad();
$d = new sesion();
$b = $d->sesion();

$error_nombre = '';
$error_oficina = '';
if (isset($_POST['registrar'])) {

  $ciudad = $a->insertar_cantidad();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

  <!-- Basic Page Needs
   ================================================== -->
  <meta charset="utf-8">
  <title>Añadir diferencia entre reportes - CAPUCLA</title>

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
  <script type="text/javascript" src="../js/filtrofecha1.js"></script>
  <script type="text/javascript" src="../js/formularioreporte.js"></script>
  <script type="text/javascript" src="../js/isnumberkey.js"></script>
  <script type="text/javascript" src="../js/isnumberkey1.js"></script>
  <script type="text/javascript" src="../js/test.js"></script>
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
          <h3 class="section-sub-title">Añadir diferencia entre reportes</h3>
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

        <form action="addcantidad_admin.php" onsubmit="return funcion()" id="formulario" name="formulario" method="POST">
          <div class="form-group">
            <label for="nombre">Fecha de reporte inicial:</label>
            <input type="date" class="form-control datepicker1" onload="filtrofecha()" name="fechaini" id="datePickerId" data-date-split-input="true" max="{{timestamp}}">
          </div>
          <div class="form-group">
            <label for="cedula" id="cedula">Número de asociados en fecha inicial:</label>
            <input type="text" onkeypress="return isNumberKey(event)" name="cantini" id="cantini" class="form-control">
          </div>
          <div class="form-group">
  <label for="dineroini_bs">Cantidad pagada en reporte inicial (en Bs.):</label>
  <input type="text" onkeypress="return isNumberKey1(this, event)" name="dineroini" id="dineroini" class="form-control">
</div>
<div class="form-group">
  <label for="dineroini_usd">Cantidad pagada en reporte inicial (en USD):</label>
  <input type="text" name="dineroini_usd" id="dineroini_usd" class="form-control" readonly>
</div>
          <div class="form-group">
            <label for="nombre">Fecha de reporte actual:</label>
            <input type="date" class="form-control datepicker2" onload="filtrofecha()" name="fechaactual" id="datefilterfrom" min="{naci}" data-date-split-input="true">
          </div>
          <div class="form-group">
            <label for="cedula" id="cedula">Número de asociados en fecha actual:</label>
            <input type="text" onkeypress="return isNumberKey(event)" name="cantactual" id="cantactual" class="form-control">
          </div>
          <div class="form-group">
            <label for="cedula" id="cedula">Cantidad pagada en reporte actual (en Bs.):</label>
            <input type="text" onkeypress="return isNumberKey(this, event)" name="dineroactual" id="dineroactual" class="form-control">
          </div>
          <div class="form-group">
  <label for="dineroini_usd">Cantidad pagada en reporte final (en USD):</label>
  <input type="text" name="dineroactual_usd" id="dineroactual_usd" class="form-control" readonly>
</div>
          <div class="form-group">
            <Center> <input name="registrar" type="submit" class="btn btn-primary" value="Registrar"></Center>
          </div>
          <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
          <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
          <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
          <script>
    // Llamar a la función cuando el usuario escribe algo en el primer campo
    document.getElementById('dineroini').oninput = convertirYMostrarEnDolares1;

    function convertirYMostrarEnDolares1() {
      var dineroIniBs = document.getElementById('dineroini').value;

      // Si el campo está vacío, borrar el valor del campo dineroini_usd
      if (dineroIniBs === '') {
        document.getElementById('dineroini_usd').value = '';
        return;
      }

      var dineroIniBs = parseFloat(dineroIniBs);
      if (isNaN(dineroIniBs)) {
        alert("Por favor, ingrese un valor numérico en el campo 'Cantidad pagada en reporte inicial (en Bs.)'.");
        return;
      }

      // Realizar la solicitud AJAX para obtener la tasa de cambio actual
      var xhr = new XMLHttpRequest();
      xhr.open('GET', 'https://openexchangerates.org/api/latest.json?app_id=b8a0329de8c64e15a085ad5883e9d9cf', true);
      xhr.onload = function() {
        if (xhr.status === 200) {
          var response = JSON.parse(xhr.responseText);
          var tipoCambio = response.rates.USD * response.rates.VES;
          var dineroIniUsd = dineroIniBs / tipoCambio;
          document.getElementById('dineroini_usd').value = dineroIniUsd.toFixed(2);
        } else {
          alert('Error al obtener la tasa de cambio');
        }
      };
      xhr.send();
    }
  </script>
            <script>
    // Llamar a la función cuando el usuario escribe algo en el primer campo
    document.getElementById('dineroactual').oninput = convertirYMostrarEnDolares;

    function convertirYMostrarEnDolares() {
      var dineroactualBs = document.getElementById('dineroactual').value;

      // Si el campo está vacío, borrar el valor del campo dineroini_usd
      if (dineroactualBs === '') {
        document.getElementById('dineroactual_usd').value = '';
        return;
      }

      var dineroactualBs = parseFloat(dineroactualBs);
      if (isNaN(dineroactualBs)) {
        alert("Por favor, ingrese un valor numérico en el campo 'Cantidad pagada en reporte final (en Bs.)'.");
        return;
      }

      // Realizar la solicitud AJAX para obtener la tasa de cambio actual
      var xhr = new XMLHttpRequest();
      xhr.open('GET', 'https://openexchangerates.org/api/latest.json?app_id=b8a0329de8c64e15a085ad5883e9d9cf', true);
      xhr.onload = function() {
        if (xhr.status === 200) {
          var response = JSON.parse(xhr.responseText);
          var tipoCambio = response.rates.USD * response.rates.VES;
          var dineroactualUsd = dineroactualBs / tipoCambio;
          document.getElementById('dineroactual_usd').value = dineroactualUsd.toFixed(2);
        } else {
          alert('Error al obtener la tasa de cambio');
        }
      };
      xhr.send();
    }
  </script>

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