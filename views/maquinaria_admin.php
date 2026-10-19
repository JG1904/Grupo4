<?php
include "../bd/sesion.php";
include "../bd/maquinaria.php";
$a = new sesion();
$b = $a->sesion();
$c = new maquinaria();
?>

<!DOCTYPE html>
<html lang="es">

<head>

  <!-- Basic Page Needs
   ================================================== -->
  <meta charset="utf-8">
  <title>Maquinarias - Ingeniería Grupo 4</title>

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
  <script type="text/javascript" src="../js/sorttable.js"></script>
  <script type="text/javascript" src="../js/myinput.js"></script>
  <script type="text/javascript" src="../js/input.js"></script>
  <style>
    .machinery-toolbar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      margin: 24px 0;
    }

    .machinery-search {
      flex: 1 1 280px;
      max-width: 460px;
    }

    .machinery-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 20px;
    }

    @media (max-width: 991px) {
      .machinery-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 575px) {
      .machinery-grid {
        grid-template-columns: 1fr;
      }
    }

    .machinery-card {
      overflow: hidden;
      background: #fff;
      border: 1px solid #e8edf2;
      border-radius: 12px;
      box-shadow: 0 8px 24px rgba(25, 42, 70, .08);
      transition: transform .2s ease, box-shadow .2s ease;
    }

    .machinery-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 14px 30px rgba(25, 42, 70, .14);
    }

    .machinery-photo {
      position: relative;
      display: flex;
      height: 190px;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      padding: 10px;
      background: #f3f6f8;
    }

    .machinery-photo img {
      width: 100%;
      height: 100%;
      object-fit: contain;
    }

    .machinery-photo--missing img {
      display: none;
    }

    .machinery-photo__fallback {
      display: none;
      color: #8a9aaa;
      font-size: 44px;
    }

    .machinery-photo--missing .machinery-photo__fallback {
      display: block;
    }

    .machinery-classification {
      position: absolute;
      bottom: 12px;
      left: 12px;
      max-width: calc(100% - 24px);
      padding: 5px 11px;
      overflow: hidden;
      color: #fff;
      background: rgba(25, 42, 70, .82);
      border-radius: 20px;
      font-size: 12px;
      font-weight: 700;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .machinery-card__body {
      padding: 16px;
    }

    .machinery-card__title {
      margin: 0;
      font-size: 18px;
      line-height: 1.4;
      text-transform: none;
      letter-spacing: 0;
    }

    .machinery-card__brand {
      margin: 4px 0 16px;
      color: #748191;
    }

    .machinery-details {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      margin: 0;
    }

    .machinery-details div {
      min-width: 0;
    }

    .machinery-details dt {
      color: #8491a0;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: .04em;
      text-transform: uppercase;
    }

    .machinery-details dd {
      margin: 2px 0 0;
      overflow-wrap: anywhere;
      color: #283747;
      font-size: 13px;
      line-height: 1.5;
    }

    .machinery-status {
      display: inline-block;
      padding: 3px 9px;
      background: #edf2f7;
      border-radius: 12px;
      font-size: 12px;
      font-weight: 700;
    }

    .machinery-card__actions {
      display: flex;
      justify-content: flex-end;
      margin-top: 18px;
      padding-top: 14px;
      border-top: 1px solid #edf0f3;
    }

    .machinery-card__edit {
      color: #218838;
      font-weight: 700;
    }

    .machinery-empty {
      grid-column: 1 / -1;
      padding: 32px;
      color: #748191;
      text-align: center;
      background: #f7f9fb;
      border-radius: 10px;
    }
  </style>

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
              <h1 class="banner-title">Listado de Maquinarias</h1>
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
          <h3 class="section-sub-title">Listado de Maquinarias</h3>
        </div>
      </div>

      <?php
      if (isset($_GET['msg1']) == "insert") {
        echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
             Maquinaria agregada exitosamente
            </div>";
      }
      if (isset($_GET['msg2']) == "update") {
        echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Información de maquinaria actualizada exitosamente
            </div>";
      }
      if (isset($_GET['msg3']) == "warning") {
        echo "<div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              La maquinaria ya fue agregada previamente
            </div>";
      }
      ?>

      <!--/ Title row end -->
      <div class="machinery-toolbar">
        <input type="search" class="form-control machinery-search" id="myInput" name="myInput" placeholder="Buscar maquinaria por modelo, placa, serial...">
        <a href="addmaquinaria_admin.php" class="btn btn-primary">Añadir información de maquinaria</a>
      </div>

      <div class="machinery-grid" id="machineryGrid">
        <?php
        $pruebas = $c->maquinaria();
        if (is_array($pruebas) && count($pruebas) > 0) {
          foreach ($pruebas as $prueba) {
            $foto = trim((string) ($prueba['foto'] ?? ''));
            $clasificacion = (string) ($prueba['descripcion_maquinaria'] ?? '');
            $modelo = (string) ($prueba['modelo_maquinaria'] ?? '');
            $marca = (string) ($prueba['marca_maquinaria'] ?? '');
            $serialMotor = (string) ($prueba['serial_motor'] ?? '');
            $serialChasis = (string) ($prueba['serial_chasis'] ?? '');
            $placa = (string) ($prueba['placa'] ?? '');
            $propiedad = (string) ($prueba['propiedad_maquinaria'] ?? '');
            $operativa = (string) ($prueba['nombre'] ?? '');
            $fotoClass = $foto === '' ? ' machinery-photo--missing' : '';
        ?>
          <article class="machinery-card">
            <div class="machinery-photo<?php echo $fotoClass; ?>">
              <?php if ($foto !== '') { ?>
                <img src="<?php echo htmlspecialchars($foto, ENT_QUOTES, 'UTF-8'); ?>" alt="Foto de <?php echo htmlspecialchars(trim($marca . ' ' . $modelo), ENT_QUOTES, 'UTF-8'); ?>" onerror="this.parentNode.classList.add('machinery-photo--missing')">
              <?php } ?>
              <span class="machinery-photo__fallback" aria-hidden="true"><i class="far fa-image"></i></span>
              <?php if ($clasificacion !== '') { ?>
                <span class="machinery-classification"><?php echo htmlspecialchars($clasificacion, ENT_QUOTES, 'UTF-8'); ?></span>
              <?php } ?>
            </div>
            <div class="machinery-card__body">
<<<<<<< HEAD
              <h4 class="machinery-card__title"><?php echo htmlspecialchars($modelo !== '' ? $modelo : '—', ENT_QUOTES, 'UTF-8'); ?></h4>
              <p class="machinery-card__brand"><?php echo htmlspecialchars($marca !== '' ? $marca : '—', ENT_QUOTES, 'UTF-8'); ?></p>
=======
              <h4 class="machinery-card__title"><?php echo htmlspecialchars($modelo !== '' ? $modelo : 'Maquinaria sin modelo', ENT_QUOTES, 'UTF-8'); ?></h4>
              <p class="machinery-card__brand"><?php echo htmlspecialchars($marca !== '' ? $marca : 'Marca no especificada', ENT_QUOTES, 'UTF-8'); ?></p>
>>>>>>> f130c6424f5de327e97d429efac4d36f3c16fbcf
              <dl class="machinery-details">
                <div>
                  <dt>Serial de motor</dt>
                  <dd><?php echo htmlspecialchars($serialMotor !== '' ? $serialMotor : '—', ENT_QUOTES, 'UTF-8'); ?></dd>
                </div>
                <div>
                  <dt>Serial de chasis</dt>
                  <dd><?php echo htmlspecialchars($serialChasis !== '' ? $serialChasis : '—', ENT_QUOTES, 'UTF-8'); ?></dd>
                </div>
                <div>
                  <dt>Placa</dt>
                  <dd><?php echo htmlspecialchars($placa !== '' ? $placa : '—', ENT_QUOTES, 'UTF-8'); ?></dd>
                </div>
                <div>
                  <dt>Empresa propietaria</dt>
                  <dd><?php echo htmlspecialchars($propiedad !== '' ? $propiedad : '—', ENT_QUOTES, 'UTF-8'); ?></dd>
                </div>
                <div>
                  <dt>Operatividad</dt>
                  <dd><span class="machinery-status"><?php echo htmlspecialchars($operativa !== '' ? $operativa : 'Sin estatus', ENT_QUOTES, 'UTF-8'); ?></span></dd>
                </div>
              </dl>
              <div class="machinery-card__actions">
                <a class="machinery-card__edit" href="editmaquinaria_admin.php?editId=<?php echo rawurlencode((string) ($prueba['id'] ?? '')); ?>" aria-label="Editar maquinaria">
                  <i class="fas fa-edit" aria-hidden="true"></i> Editar
                </a>
              </div>
            </div>
          </article>
        <?php
          }
        } else {
        ?>
          <p class="machinery-empty">No hay maquinarias registradas.</p>
        <?php } ?>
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
  <script src="../plugins/google-map/map.js" defer></script>

  <!-- Template custom -->
  <script src="../js/script.js"></script>
  <script>
    document.getElementById('myInput').addEventListener('input', function () {
      var searchTerm = this.value.trim().toLocaleLowerCase();
      document.querySelectorAll('#machineryGrid .machinery-card').forEach(function (card) {
        card.hidden = card.textContent.toLocaleLowerCase().indexOf(searchTerm) === -1;
      });
    });
  </script>

  </div><!-- Body inner end -->
</body>

</html>