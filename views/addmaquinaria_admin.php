<?php
        include "../bd/insertar_maquinaria.php";
        include "../bd/descripcionmaquinaria.php";
        include "../bd/modelomaquinaria.php";
        include "../bd/marcamaquinaria.php";
        include "../bd/propiedadmaquinaria.php";
        include "../bd/sesion.php";
        include "../bd/estado.php";
        $a =  new insertar_maquinaria();
        $d = new sesion();
        $b = $d->sesion(); 
        $f = new estado();
        $g = new descripcionmaquinaria();
        $h = new modelomaquinaria();
        $i = new marcamaquinaria();
        $j = new propiedadmaquinaria();
        $error_descripcion = '';
        $error_motor = '';
        $error_modelo = '';
        $error_marca = '';
        $error_chasis = '';
        $error_propietario = '';
        if (isset($_POST['registrar'])) 
        {
          if(empty($_POST["serial_motor"])){
            $error_motor="<p>Ingrese el serial del motor</p>";
            $code = 1;
          }else if(empty($_POST["descripcion"])){
            $error_descripcion="<p>Ingrese la descripción de la maquinaria</p>";
            $code = 1;
          }else if(empty($_POST["modelo"])){
            $error_modelo="<p>Ingrese el modelo de la maquinaria</p>";
            $code = 1;
          }else if(empty($_POST["marca"])){
            $error_marca="<p>Ingrese la marca de la maquinaria</p>";
            $code = 1;
          }else if(empty($_POST["serial_chasis"])){
            $error_chasis="<p>Ingrese el serial de chasis de la maquinaria</p>";
            $code = 1;
          }else{
              $ciudad = $a-> insertar_maquinaria();
  
          }
             
        }
        ?>

   <!DOCTYPE html>
   <html lang="en">
   <head>
   
     <!-- Basic Page Needs
   ================================================== -->
     <meta charset="utf-8">
     <title>Añadir maquinaria - Ingeniería Grupo 4</title>
   
     <!-- Mobile Specific Metas
   ================================================== -->
     <meta http-equiv="X-UA-Compatible" content="IE=edge">
     <meta name="description" content="Construction Html5 Template">
     <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
     <meta name=author content="Themefisher">
     <meta name=generator content="Themefisher Constra HTML Template v1.0">
   
     <!-- Favicon
   ================================================== -->
<<<<<<< HEAD
     <link rel="icon" type="image/png" href="../images/logopal.png">
=======
     <link rel="icon" type="image/png" href="../images/logopal.jpg">
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
   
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
<<<<<<< HEAD
   <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/banner.png)">
=======
   <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/bombero2.jpg)">
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
<div class="banner-text">
<div class="container">

    <div class="row">
      <div class="col-lg-12">
          <div class="banner-heading">
            <h1 class="banner-title">Maquinarias</h1>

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
           <h3 class="section-sub-title">Añadir maquinaria</h3>
         </div>
       </div>
       <!--/ Title row end -->
       <div class="container">
       <?php
    if (($_GET['msg1'] ?? '') === "insert") {
      echo "<div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              La maquinaria ingresada ya existe, por favor registre otra.
            </div>";
      }
    if (($_GET['msg2'] ?? '') === "insert") {
      echo "<div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              El serial de motor ingresado ya existe, por favor registre otro.
            </div>";
      } 
        ?>
    
  <?php
  $messages = array(
    'required' => 'Completa los campos obligatorios antes de guardar.',
    'duplicate' => 'Ya existe una maquinaria con esa clasificación y ese serial de motor.',
    'photo_upload' => 'No se pudo subir la foto. Inténtalo nuevamente.',
    'photo_size' => 'La foto supera el tamaño máximo permitido de 5 MB.',
    'photo_type' => 'El archivo debe ser una imagen JPG, PNG o WEBP.',
    'save' => 'No se pudo guardar la maquinaria. Revisa los datos e inténtalo nuevamente.'
  );
  $messageCode = $_GET['msg'] ?? '';
  if (isset($messages[$messageCode])) {
    echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars($messages[$messageCode], ENT_QUOTES, 'UTF-8') . '</div>';
  }
  ?>

  <form action="addmaquinaria_admin.php" id="formulario" name="formulario" method="POST" enctype="multipart/form-data">

    <div class="form-group">
      <label for="nombre">Clasificación de la maquinaria:</label>
      <select class="form-control" name="descripcion">
      <option value="" selected="true" disabled="disabled">Seleccione</option>
        <?php
        $query = $g->descripcionmaquinaria();
        foreach ($query as $valores) :
          echo '<option value="' . htmlspecialchars($valores['id'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($valores["descripcion_maquinaria"], ENT_QUOTES, 'UTF-8') . '</option>';
          endforeach;
        ?>
      </select>
      <span class="text-danger"><?php echo $error_descripcion; ?></span>
    </div>

    <div class="form-group">
      <label for="nombre">Modelo de la maquinaria:</label>
      <select class="form-control" name="modelo">
      <option value="" selected="true" disabled="disabled">Seleccione</option>
        <?php
        $query = $h->modelomaquinaria();
        foreach ($query as $valores) : 
          echo '<option value="' . htmlspecialchars($valores['id'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($valores["modelo_maquinaria"], ENT_QUOTES, 'UTF-8') . '</option>';
          endforeach;
        ?>
      </select>
      <span class="text-danger"><?php echo $error_modelo; ?></span>
    </div>

        <div class="form-group">
      <label for="nombre">Marca de la maquinaria:</label>
      <select class="form-control" name="marca">
      <option value="" selected="true" disabled="disabled">Seleccione</option>
        <?php
        $query = $i->marcamaquinaria();
        foreach ($query as $valores) : 
          echo '<option value="' . htmlspecialchars($valores['id'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($valores["marca_maquinaria"], ENT_QUOTES, 'UTF-8') . '</option>';
          endforeach;
        ?>
      </select>
      <span class="text-danger"><?php echo $error_marca; ?></span>
    </div>

    <div class="form-group">
    <label for="form-control" name="serial_motor">Serial de motor de maquinaria:</label>
    <input type="text" class="form-control" id="serialmotor" maxlength="50" name="serial_motor">
    <span class="text-danger"><?php echo $error_motor; ?></span>
    </div>

    <div class="form-group">
    <label for="form-control" name="serial_chasis">Serial de chasis de maquinaria:</label>
    <input type="text" class="form-control" id="serialchasis" maxlength="50" name="serial_chasis">
    <span class="text-danger"><?php echo $error_chasis; ?></span>
    </div>

    <div class="form-group">
    <label for="form-control" name="placa">Placa de la maquinaria:</label>
    <input type="text" class="form-control" id="placa" maxlength=50 name="placa" id="placa">
    </div>

    <div class="form-group">
      <label for="foto">Foto de la maquinaria (opcional):</label>
      <input type="file" class="form-control" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
      <small class="form-text text-muted">Formatos permitidos: JPG, PNG o WEBP. Tamaño máximo: 5 MB.</small>
      <img id="foto-preview" alt="Vista previa de la foto" style="display:none; max-width:100%; max-height:280px; margin-top:12px; border-radius:8px;">
    </div>

    <div class="form-group">
      <label for="nombre">Empresa propietaria de la maquinaria:</label>
      <select class="form-control" name="propietario">
      <option value="" selected="true" disabled="disabled">Seleccione</option>
        <?php
        $query = $j->propiedadmaquinaria();
        foreach ($query as $valores) :
          echo '<option value="' . htmlspecialchars($valores['id'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($valores["propiedad_maquinaria"], ENT_QUOTES, 'UTF-8') . '</option>';
          endforeach;
        ?>
      </select>
      <span class="text-danger"><?php echo $error_propietario; ?></span>
    </div>

    <div class="form-group">
    <label for="">Estatus de Operatividad de la maquinaria</label>
    <select class="form-control" name="operativa">
    <option value="" selected="true" disabled="disabled">Seleccione</option>
      <?php
      $query = $f ->estado();
      foreach ($query as $valores) :
        echo '<option value="' . htmlspecialchars($valores['id'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($valores["nombre"], ENT_QUOTES, 'UTF-8') . '</option>';
        endforeach;
      ?>
    </select>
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
     <script>
       document.getElementById('foto').addEventListener('change', function () {
         var preview = document.getElementById('foto-preview');
         if (this.files && this.files[0]) {
           preview.src = URL.createObjectURL(this.files[0]);
           preview.style.display = 'block';
         } else {
           preview.removeAttribute('src');
           preview.style.display = 'none';
         }
       });
     </script>
   
     </div><!-- Body inner end -->
     </body>
   
     </html>