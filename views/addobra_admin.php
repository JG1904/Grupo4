<?php
        include "../bd/insertar_obra.php";
        include "../bd/cliente.php";
        include "../bd/sesion.php";
        $a =  new insertar_obra();
        $d = new sesion();
        $b = $d->sesion();
        $g = new cliente();
        if (isset($_POST['registrar'])) {
          $a->insertar_obra();
        }
        ?>

   <!DOCTYPE html>
   <html lang="en">
   <head>

     <!-- Basic Page Needs
   ================================================== -->
     <meta charset="utf-8">
     <title>Añadir obra - Ingeniería Grupo 4</title>

     <!-- Mobile Specific Metas
   ================================================== -->
     <meta http-equiv="X-UA-Compatible" content="IE=edge">
     <meta name="description" content="Construction Html5 Template">
     <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
     <meta name=author content="Themefisher">
     <meta name=generator content="Themefisher Constra HTML Template v1.0">

     <!-- Favicon
   ================================================== -->
     <link rel="icon" type="image/png" href="../images/logopal.png">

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
     <script type="text/javascript" src="../js/isnumberkey.js"></script>
     <script type="text/javascript" src="../js/test.js"></script>
   </head>
   <body>

<?php
   include 'header.php';
?>
   <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/banner.png)">
<div class="banner-text">
<div class="container">

    <div class="row">
      <div class="col-lg-12">
          <div class="banner-heading">
            <h1 class="banner-title">Obras</h1>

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
           <h3 class="section-sub-title">Añadir obra</h3>
         </div>
       </div>
       <!--/ Title row end -->
       <div class="container">
       <?php
    if (($_GET['msg1'] ?? '') === "insert") {
      echo "<div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              La obra ingresada ya existe, por favor registre otra.
            </div>";
      }
        ?>

  <?php
  $messages = array(
    'required' => 'Completa los campos obligatorios antes de guardar.',
    'invalid' => 'Revisa los datos: el nombre, cliente, fecha o valores numéricos no son válidos.',
    'duplicate' => 'Ya existe una obra con ese nombre.',
    'photo_upload' => 'No se pudo subir la foto. Inténtalo nuevamente.',
    'photo_size' => 'La foto supera el tamaño máximo permitido de 5 MB.',
    'photo_type' => 'El archivo debe ser una imagen JPG, PNG o WEBP.',
    'save' => 'No se pudo guardar la obra. Revisa los datos e inténtalo nuevamente.'
  );
  $messageCode = $_GET['msg'] ?? '';
  if (isset($messages[$messageCode])) {
    echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars($messages[$messageCode], ENT_QUOTES, 'UTF-8') . '</div>';
  }
  ?>

  <form action="addobra_admin.php" id="formulario" name="formulario" method="POST" enctype="multipart/form-data">

    <div class="form-group">
      <label for="nombre">Nombre de la obra:</label>
      <input type="text" class="form-control" id="nombre" maxlength="150" name="nombre" required>
    </div>

    <div class="form-group">
      <label for="cliente">Cliente de la obra:</label>
      <select class="form-control" id="cliente" name="cliente" required>
        <option value="" selected disabled>Seleccione</option>
        <?php
        $query = $g->cliente();
        foreach ($query as $valores) :
          echo '<option value="' . htmlspecialchars($valores['id'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($valores["cliente_ingresos"], ENT_QUOTES, 'UTF-8') . '</option>';
          endforeach;
        ?>
      </select>
    </div>

    <div class="form-group">
      <label for="fecha_contrato">Fecha de contrato:</label>
      <input type="date" class="form-control" id="fecha_contrato" name="fecha_contrato" required>
    </div>

    <div class="form-group">
      <label for="monto_global">Monto global:</label>
      <input type="text" inputmode="decimal" class="form-control" id="monto_global" name="monto_global" maxlength="16" pattern="[0-9]+([,][0-9]{1,2})?" required>
    </div>

    <div class="form-group">
      <label for="tasa">Tasa:</label>
      <input type="text" inputmode="decimal" class="form-control" id="tasa" name="tasa" maxlength="16" pattern="[0-9]+([,][0-9]{1,2})?" required>
    </div>

    <div class="form-group">
      <label for="reconversion">Reconversión:</label>
      <input type="text" class="form-control" id="reconversion" readonly aria-live="polite" placeholder="Se calcula automáticamente">
      <small class="form-text text-muted">Resultado de multiplicar el monto global por la tasa. No se puede editar.</small>
    </div>

    <div class="form-group">
      <div class="form-check">
        <input type="checkbox" class="form-check-input" id="es_publico" name="es_publico" value="1">
        <label class="form-check-label" for="es_publico">Obra pública</label>
      </div>
    </div>

    <div class="form-group">
      <div class="form-check">
        <input type="checkbox" class="form-check-input" id="res_social_como_gasto" name="res_social_como_gasto" value="1">
        <label class="form-check-label" for="res_social_como_gasto">Responsabilidad social como gasto</label>
      </div>
    </div>

    <div class="form-group">
      <div class="form-check">
        <input type="checkbox" class="form-check-input" id="aplica_timbre_fiscal" name="aplica_timbre_fiscal" value="1">
        <label class="form-check-label" for="aplica_timbre_fiscal">Aplica timbre fiscal</label>
      </div>
    </div>

    <div class="form-group">
      <label for="foto">Foto de la obra (opcional):</label>
      <input type="file" class="form-control" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
      <small class="form-text text-muted">Formatos permitidos: JPG, PNG o WEBP. Tamaño máximo: 5 MB.</small>
      <img id="foto-preview" alt="Vista previa de la foto" style="display:none; max-width:100%; max-height:280px; margin-top:12px; border-radius:8px;">
    </div>

    <div class="form-group">
    <Center> <input name="registrar" type="submit" class="btn btn-primary"  value="Registrar"></Center>
    </div>

  </form>
</div>
     </div>
   </section>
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
     <script src="../js/formulario_obra.js"></script>

     </div><!-- Body inner end -->
     </body>

     </html>