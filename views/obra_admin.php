<?php
include "../bd/sesion.php";
include "../bd/obra.php";
include "../bd/obra_modulos.php";
$a = new sesion();
$b = $a->sesion();
$c = new obra();
$d = new obra_modulos();
?>

<!DOCTYPE html>
<html lang="es">

<head>

  <!-- Basic Page Needs
   ================================================== -->
  <meta charset="utf-8">
  <title>Obras - Ingeniería Grupo 4</title>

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
  <script type="text/javascript" src="../js/sorttable.js"></script>
  <script type="text/javascript" src="../js/myinput.js"></script>
  <script type="text/javascript" src="../js/input.js"></script>
  <style>
    .obra-toolbar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      margin: 24px 0;
    }

    .obra-search {
      flex: 1 1 280px;
      max-width: 460px;
    }

    .obra-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 20px;
    }

    @media (max-width: 991px) {
      .obra-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 575px) {
      .obra-grid {
        grid-template-columns: 1fr;
      }
    }

    .obra-card {
      overflow: hidden;
      background: #fff;
      border: 1px solid #e8edf2;
      border-radius: 12px;
      box-shadow: 0 8px 24px rgba(25, 42, 70, .08);
      transition: transform .2s ease, box-shadow .2s ease;
    }

    .obra-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 14px 30px rgba(25, 42, 70, .14);
    }

    .obra-photo {
      position: relative;
      display: flex;
      height: 190px;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      padding: 10px;
      background: #f3f6f8;
    }

    .obra-photo img {
      width: 100%;
      height: 100%;
      object-fit: contain;
    }

    .obra-photo__link {
      display: flex;
      width: 100%;
      height: 100%;
      align-items: center;
      justify-content: center;
    }

    .obra-photo--missing img {
      display: none;
    }

    .obra-photo__fallback {
      display: none;
      color: #8a9aaa;
      font-size: 44px;
    }

    .obra-photo--missing .obra-photo__fallback {
      display: block;
    }

    .obra-classification {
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

    .obra-card__body {
      padding: 16px;
    }

    .obra-card__title {
      margin: 0;
      font-size: 18px;
      line-height: 1.4;
      text-transform: none;
      letter-spacing: 0;
    }

    .obra-card__brand {
      margin: 4px 0 16px;
      color: #748191;
    }

    .obra-details {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      margin: 0;
    }

    .obra-details div {
      min-width: 0;
    }

    .obra-details dt {
      color: #8491a0;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: .04em;
      text-transform: uppercase;
    }

    .obra-details dd {
      margin: 2px 0 0;
      overflow-wrap: anywhere;
      color: #283747;
      font-size: 13px;
      line-height: 1.5;
    }

    .obra-card__actions {
      display: flex;
      flex-wrap: wrap;
      gap: 14px;
      justify-content: flex-end;
      margin-top: 18px;
      padding-top: 14px;
      border-top: 1px solid #edf0f3;
    }

    .obra-card__edit {
      color: #218838;
      font-weight: 700;
    }

    .addendum-card__edit {
      color: #0d6efd;
      font-weight: 700;
    }

    .addendum-card__edit:hover {
      color: #0b5ed7;
      text-decoration: underline;
    }

    .obra-status {
      display: inline-block;
      padding: 3px 9px;
      background: #edf2f7;
      border-radius: 12px;
      font-size: 12px;
      font-weight: 700;
    }

    .obra-empty {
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
  <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/banner.png)">
    <div class="banner-text">
      <div class="container">
        <div class="row">
          <div class="col-lg-12">
            <div class="banner-heading">
              <h1 class="banner-title">Listado de Obras</h1>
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
          <h3 class="section-sub-title">Listado de Obras</h3>
        </div>
      </div>

      <?php
      if (($_GET['msg1'] ?? '') === "insert") {
        echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
             Obra agregada exitosamente
            </div>";
      }
      if (($_GET['msg2'] ?? '') === "update") {
        echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              Información de obra actualizada exitosamente
            </div>";
      }
      if (($_GET['msg3'] ?? '') === "warning") {
        echo "<div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              La obra ya fue agregada previamente
            </div>";
      }
      ?>

      <!--/ Title row end -->
      <div class="obra-toolbar">
        <input type="search" class="form-control obra-search" id="myInput" name="myInput" placeholder="Buscar obra por nombre, cliente...">
        <a href="addobra_admin.php" class="btn btn-primary">Añadir información de obra</a>
      </div>

      <div class="obra-grid" id="obraGrid">
        <?php
        $pruebas = $c->obra();
        if (is_array($pruebas) && count($pruebas) > 0) {
          foreach ($pruebas as $prueba) {
            $foto = trim((string) ($prueba['foto'] ?? ''));
            $nombre = (string) ($prueba['nombre'] ?? '');
            $fecha_contrato = (string) ($prueba['fecha_contrato'] ?? '');
            $monto_global = (string) ($prueba['monto_global'] ?? '');
            $es_publico = (string) ($prueba['es_publico'] ?? '');
            $tasa = (string) ($prueba['tasa'] ?? '');
            $reconversion = (string) ($prueba['reconversion'] ?? '');
            $res_social = (string) ($prueba['res_social_como_gasto'] ?? '');
            $aplica_timbre_fiscal = (string) ($prueba['aplica_timbre_fiscal'] ?? '');
            $cliente = (string) ($prueba['nombre_cliente'] ?? '');
            $totalAddendums = (int) ($prueba['total_addendums'] ?? 0);
            $fechaFormateada = $fecha_contrato !== '' ? date('d/m/Y', strtotime($fecha_contrato)) : '—';
            $fotoClass = $foto === '' ? ' obra-photo--missing' : '';
        ?>
          <article class="obra-card">
            <div class="obra-photo<?php echo $fotoClass; ?>">
              <a class="obra-photo__link" href="obra_menu_admin.php?obraId=<?php echo rawurlencode((string) ($prueba['id'] ?? '')); ?>" aria-label="Abrir el menú de la obra <?php echo htmlspecialchars($nombre !== '' ? $nombre : 'sin nombre', ENT_QUOTES, 'UTF-8'); ?>">
              <?php if ($foto !== '') { ?>
                <img src="<?php echo htmlspecialchars($foto, ENT_QUOTES, 'UTF-8'); ?>" alt="Foto de <?php echo htmlspecialchars($nombre !== '' ? $nombre : 'la obra', ENT_QUOTES, 'UTF-8'); ?>" onerror="this.parentNode.classList.add('obra-photo--missing')">
              <?php } ?>
              <span class="obra-photo__fallback" aria-hidden="true"><i class="far fa-image"></i></span>
              </a>
            </div>
            <div class="obra-card__body">
              <h4 class="obra-card__title"><?php echo htmlspecialchars($nombre !== '' ? $nombre : 'Obra sin nombre', ENT_QUOTES, 'UTF-8'); ?></h4>
              <p class="obra-card__brand">Cliente: <?php echo htmlspecialchars($cliente !== '' ? $cliente : '—', ENT_QUOTES, 'UTF-8'); ?></p>
              <dl class="obra-details">
                <div>
                  <dt>Fecha de contrato</dt>
                  <dd><?php echo htmlspecialchars($fechaFormateada, ENT_QUOTES, 'UTF-8'); ?></dd>
                </div>
                <div>
                  <dt>Monto global</dt>
                  <dd><?php echo $monto_global !== '' ? htmlspecialchars('$ ' . number_format((float) $monto_global, 2, ',', '.'), ENT_QUOTES, 'UTF-8') : '—'; ?></dd>
                </div>
                <div>
                  <dt>Tasa</dt>
                  <dd><?php echo $tasa !== '' ? htmlspecialchars('Bs. ' . number_format((float) $tasa, 2, ',', '.'), ENT_QUOTES, 'UTF-8') : '—'; ?></dd>
                </div>
                <div>
                  <dt>Reconversión</dt>
                  <dd><?php echo $reconversion !== '' ? htmlspecialchars('Bs. ' . number_format((float) $reconversion, 2, ',', '.'), ENT_QUOTES, 'UTF-8') : '—'; ?></dd>
                </div>
                <div>
                  <dt>Obra pública</dt>
                  <dd><?php echo $es_publico === 't' ? 'Sí' : 'No'; ?></dd>
                </div>
                <div>
                  <dt>Responsabilidad social como gasto</dt>
                  <dd><?php echo $res_social === 't' ? 'Sí' : 'No'; ?></dd>
                </div>
                <div>
                  <dt>Aplica timbre fiscal</dt>
                  <dd><?php echo $aplica_timbre_fiscal === 't' ? 'Sí' : 'No'; ?></dd>
                </div>
                <div>
                  <dt>Addendums</dt>
                  <dd><?php echo $totalAddendums > 0 ? htmlspecialchars($totalAddendums . ' registrado' . ($totalAddendums > 1 ? 's' : ''), ENT_QUOTES, 'UTF-8') : 'Ninguno'; ?></dd>
                </div>
              </dl>
              <div class="obra-card__actions">
                <a class="addendum-card__edit" href="editobra_admin.php?editId=<?php echo rawurlencode((string) ($prueba['id'] ?? '')); ?>#seccion-addendums" aria-label="Gestionar addendums de <?php echo htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8'); ?>">
                  <i class="fas fa-file-contract" aria-hidden="true"></i> <?php echo $totalAddendums > 0 ? 'Addendums (' . $totalAddendums . ')' : 'Agregar addéndum'; ?>
                </a>
                <a class="obra-card__edit" href="editobra_admin.php?editId=<?php echo rawurlencode((string) ($prueba['id'] ?? '')); ?>" aria-label="Editar obra <?php echo htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8'); ?>">
                  <i class="fas fa-edit" aria-hidden="true"></i> Editar
                </a>
              </div>
            </div>
          </article>
        <?php
          }
        } else {
        ?>
          <p class="obra-empty">No hay obras registradas.</p>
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
      document.querySelectorAll('#obraGrid .obra-card').forEach(function (card) {
        card.hidden = card.textContent.toLocaleLowerCase().indexOf(searchTerm) === -1;
      });
    });
  </script>

  </div><!-- Body inner end -->
</body>

</html>