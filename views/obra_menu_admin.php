<?php
include "../bd/sesion.php";
include "../bd/obra_modulos.php";

$session = new sesion();
$session->sesion();

$modulosObra = new obra_modulos();
$obraId = isset($_GET['obraId']) && is_string($_GET['obraId']) ? trim($_GET['obraId']) : '';
$obra = $modulosObra->obtener_obra($obraId);
$modulos = array(
  'ingresos' => array('label' => 'Ingresos', 'description' => 'Registrar y consultar los ingresos de esta obra.', 'icon' => 'fa-money-bill-wave'),
  'gastos' => array('label' => 'Gastos', 'description' => 'Registrar y consultar los gastos asociados a esta obra.', 'icon' => 'fa-file-invoice-dollar'),
  'materiales' => array('label' => 'Materiales proyectados', 'description' => 'Planificar y consultar los materiales requeridos.', 'icon' => 'fa-cubes'),
  'mano_obra' => array('label' => 'Mano de obra proyectada', 'description' => 'Planificar los cargos, días y costos de mano de obra.', 'icon' => 'fa-hard-hat'),
  'equipos' => array('label' => 'Equipos proyectados', 'description' => 'Planificar las horas y tarifas de los equipos.', 'icon' => 'fa-truck-loading'),
  'admin_proyectado' => array('label' => 'Gastos administrativos proyectados', 'description' => 'Registrar y consultar los montos administrativos previstos.', 'icon' => 'fa-file-invoice-dollar'),
  'utilidad_proyectado' => array('label' => 'Utilidades proyectadas', 'description' => 'Registrar y consultar las utilidades previstas.', 'icon' => 'fa-chart-line')
);
$versionesProyeccion = $obra !== null ? $modulosObra->obtener_versiones_proyeccion($obraId) : array();
$versionProyeccionId = '';
$errorVersionesProyeccion = $versionesProyeccion === false;
if (is_array($versionesProyeccion)) {
  $versionSolicitada = isset($_GET['versionId']) && is_string($_GET['versionId']) ? trim($_GET['versionId']) : '';
  foreach ($versionesProyeccion as $version) {
    if (($versionSolicitada !== '' && (string) $version['id'] === $versionSolicitada) ||
        ($versionSolicitada === '' && $version['es_original'] === 't')) {
      $versionProyeccionId = (string) $version['id'];
      break;
    }
  }
  if ($versionProyeccionId === '') {
    $errorVersionesProyeccion = true;
  }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Gestión de obra - Ingeniería Grupo 4</title>
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
  <link rel="icon" type="image/png" href="../images/logopal.png">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../plugins/animate-css/animate.css">
  <link rel="stylesheet" href="../plugins/slick/slick.css">
  <link rel="stylesheet" href="../plugins/slick/slick-theme.css">
  <link rel="stylesheet" href="../plugins/colorbox/colorbox.css">
  <link rel="stylesheet" href="../css/style.css">
  <style>
    .obra-menu-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 20px;
      margin: 28px 0;
    }

    @media (max-width: 991px) {
      .obra-menu-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (max-width: 575px) {
      .obra-menu-grid { grid-template-columns: 1fr; }
    }

    .obra-menu-card {
      display: flex;
      min-height: 190px;
      flex-direction: column;
      padding: 24px;
      color: inherit;
      background: #fff;
      border: 1px solid #e8edf2;
      border-radius: 12px;
      box-shadow: 0 8px 24px rgba(25, 42, 70, .08);
      transition: transform .2s ease, box-shadow .2s ease;
    }

    .obra-menu-card:hover {
      color: inherit;
      text-decoration: none;
      transform: translateY(-4px);
      box-shadow: 0 14px 30px rgba(25, 42, 70, .14);
    }

    .obra-menu-card__icon {
      margin-bottom: 16px;
      color: #ffb600;
      font-size: 30px;
    }

    .obra-projection-version-form {
      max-width: 480px;
      margin: 20px auto;
    }

    .obra-menu-card h4 { margin-bottom: 8px; }
    .obra-menu-card p { margin-bottom: 16px; color: #748191; }
    .obra-menu-card__action { margin-top: auto; color: #218838; font-weight: 700; }
  </style>
</head>
<body>
  <?php include 'header.php'; ?>

  <div id="banner-area" class="banner-area" style="background-image:url(../images/banner/banner.png)">
    <div class="banner-text">
      <div class="container">
        <div class="row">
          <div class="col-lg-12">
            <div class="banner-heading">
              <h1 class="banner-title">Gestión de obra</h1>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <section class="main-container pb-4">
    <div class="container">
      <?php if ($obra === null) { ?>
        <div class="alert alert-danger" role="alert">No se encontró la obra solicitada.</div>
        <a href="obra_admin.php" class="btn btn-secondary">Volver al listado de obras</a>
      <?php } else { ?>
        <div class="row text-center">
          <div class="col-lg-12">
            <h3 class="section-sub-title"><?php echo htmlspecialchars($obra['nombre'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p>Selecciona el área de la obra que deseas consultar o registrar.</p>
          </div>
        </div>
        <?php if ($errorVersionesProyeccion) { ?>
          <div class="alert alert-danger" role="alert">No se pudieron cargar las versiones de los proyectados de esta obra.</div>
        <?php } else { ?>
          <form method="GET" action="obra_menu_admin.php" class="obra-projection-version-form">
            <input type="hidden" name="obraId" value="<?php echo htmlspecialchars($obraId, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="form-group">
              <label for="menu_version_proyeccion_id">Versión de los proyectados:</label>
              <select class="form-control" id="menu_version_proyeccion_id" name="versionId" required>
                <?php foreach ($versionesProyeccion as $version) { ?>
                  <option value="<?php echo htmlspecialchars($version['id'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo (string) $version['id'] === $versionProyeccionId ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($version['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                  </option>
                <?php } ?>
              </select>
            </div>
            <button type="submit" class="btn btn-outline-primary">Ver versión</button>
          </form>
        <?php } ?>
        <div class="obra-menu-grid">
          <?php foreach ($modulos as $key => $modulo) { ?>
            <a class="obra-menu-card" href="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=<?php echo rawurlencode($key); ?><?php echo in_array($key, array('materiales', 'mano_obra', 'equipos', 'admin_proyectado', 'utilidad_proyectado'), true) && $versionProyeccionId !== '' ? '&versionId=' . rawurlencode($versionProyeccionId) : ''; ?>">
              <span class="obra-menu-card__icon" aria-hidden="true"><i class="fas <?php echo htmlspecialchars($modulo['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i></span>
              <h4><?php echo htmlspecialchars($modulo['label'], ENT_QUOTES, 'UTF-8'); ?></h4>
              <p><?php echo htmlspecialchars($modulo['description'], ENT_QUOTES, 'UTF-8'); ?></p>
              <span class="obra-menu-card__action">Acceder <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
            </a>
          <?php } ?>
        </div>
        <a href="obra_admin.php" class="btn btn-secondary">Volver al listado de obras</a>
      <?php } ?>
    </div>
  </section>

  <?php include 'footer.php'; ?>
  <script src="../plugins/jQuery/jquery.min.js"></script>
  <script src="../plugins/bootstrap/bootstrap.min.js" defer></script>
  <script src="../plugins/slick/slick.min.js"></script>
  <script src="../plugins/slick/slick-animation.min.js"></script>
  <script src="../plugins/colorbox/jquery.colorbox.js"></script>
  <script src="../plugins/shuffle/shuffle.min.js" defer></script>
  <script src="../js/script.js"></script>
</body>
</html>
