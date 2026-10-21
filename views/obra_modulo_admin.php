<?php
include "../bd/sesion.php";
include "../bd/obra_modulos.php";
include_once "../bd/obra_documentos.php";

$session = new sesion();
$session->sesion();

$modulosObra = new obra_modulos();
$obraId = isset($_GET['obraId']) && is_string($_GET['obraId']) ? trim($_GET['obraId']) : '';
$moduloId = isset($_GET['modulo']) && is_string($_GET['modulo']) ? $_GET['modulo'] : '';
$modulos = array(
  'ingresos' => array(
    'title' => 'Ingresos',
    'description' => 'Registrar y consultar los ingresos asociados a la obra.',
    'editable' => true,
    'columns' => array('fecha_ingreso' => 'Fecha', 'tipo' => 'Tipo de ingreso', 'monto_bruto' => 'Monto bruto (Bs.)', 'tasa_bcv' => 'Tasa BCV (Bs./USD)', 'reconversion' => 'Reconversión (USD)')
  ),
  'gastos' => array(
    'title' => 'Gastos',
    'description' => 'Registrar y consultar los gastos asociados a la obra.',
    'editable' => true,
    'columns' => array('fecha_gasto' => 'Fecha', 'tipo' => 'Tipo de gasto', 'monto_bruto_bs' => 'Monto (Bs.)', 'monto_bruto_dolares' => 'Monto (USD)', 'fiscal' => 'Fiscal')
  ),
  'materiales' => array(
    'title' => 'Materiales proyectados',
    'description' => 'Registrar los materiales previstos para la obra.',
    'columns' => array('descripcion' => 'Material', 'cantidad' => 'Cantidad', 'unidad' => 'Unidad', 'costo_proyectado' => 'Costo proyectado')
  ),
  'mano_obra' => array(
    'title' => 'Mano de obra proyectada',
    'description' => 'Registrar los cargos y costos de mano de obra previstos.',
    'columns' => array('cargo' => 'Cargo', 'dias_estimados' => 'Días estimados', 'costo_dia' => 'Costo por día')
  ),
  'equipos' => array(
    'title' => 'Equipos proyectados',
    'description' => 'Registrar los equipos y costos previstos para la obra.',
    'columns' => array('descripcion' => 'Equipo', 'horas_estimadas' => 'Horas estimadas', 'tarifa_hora' => 'Tarifa por hora')
  ),
  'admin_proyectado' => array(
    'title' => 'Gastos administrativos proyectados',
    'description' => 'Registrar y consultar los montos proyectados para gastos administrativos.',
    'columns' => array('costo_proyectado' => 'Costo proyectado (Bs.)')
  ),
  'utilidad_proyectado' => array(
    'title' => 'Utilidades proyectadas',
    'description' => 'Registrar y consultar los montos proyectados de utilidad.',
    'columns' => array('costo_proyectado' => 'Costo proyectado (Bs.)')
  )
);
$modulosProyectados = array('materiales', 'mano_obra', 'equipos', 'admin_proyectado', 'utilidad_proyectado');
$esModuloProyectado = in_array($moduloId, $modulosProyectados, true);
$mensajes = array(
  'success' => 'Registro guardado correctamente.',
  'imported' => 'La importación se guardó correctamente.',
  'updated' => 'Gasto actualizado correctamente.',
  'income_updated' => 'Ingreso actualizado correctamente.',
  'deduction_saved' => 'Deducción registrada correctamente.',
  'deduction_updated' => 'Deducción actualizada correctamente.',
  'required' => 'Completa todos los campos obligatorios.',
  'invalid' => 'Revisa los datos ingresados y sus formatos.',
  'version_exists' => 'Ya existe un addendum con ese nombre en esta obra.',
  'version_invalid' => 'Selecciona una versión válida de la proyección.',
  'save' => 'No se pudo guardar el registro. Verifica los datos e inténtalo nuevamente.',
  'rate_unavailable' => 'No se encontró la tasa oficial BCV para esa fecha o no fue posible consultarla. Intenta nuevamente.',
  'not_found' => 'No se encontró el registro solicitado dentro de esta obra.'
);
$obra = $modulosObra->obtener_obra($obraId);
$messageCode = isset($_GET['msg']) && is_string($_GET['msg']) ? $_GET['msg'] : '';
$mensaje = $mensajes[$messageCode] ?? '';
$messageType = in_array($messageCode, array('success', 'imported', 'updated', 'income_updated', 'deduction_saved', 'deduction_updated'), true) ? 'success' : 'danger';
$opciones = array();
$registros = array();
$queryError = false;
$versionesProyeccion = array();
$versionProyeccionId = '';
$versionProyeccionNombre = '';
$editingGastoId = isset($_GET['editarGasto']) && is_string($_GET['editarGasto']) ? trim($_GET['editarGasto']) : '';
$editingIngresoId = isset($_GET['editarIngreso']) && is_string($_GET['editarIngreso']) ? trim($_GET['editarIngreso']) : '';
$editingDeduccionId = isset($_GET['editarDeduccion']) && is_string($_GET['editarDeduccion']) ? trim($_GET['editarDeduccion']) : '';
$importPreview = array();
$importMessages = array(
  'preview_ready' => 'Revisa los datos extraídos y confirma la importación.'
);
$importMessage = '';
$importMessageType = 'info';

if (isset($modulos[$moduloId]) && $obra !== null && $esModuloProyectado) {
  $versionesProyeccion = $modulosObra->obtener_versiones_proyeccion($obraId);
  if ($versionesProyeccion === false) {
    $queryError = true;
  } else {
    $versionSolicitada = '';
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' &&
        isset($_POST['version_proyeccion_id']) && is_string($_POST['version_proyeccion_id'])) {
      $versionSolicitada = trim($_POST['version_proyeccion_id']);
    } elseif (isset($_GET['versionId']) && is_string($_GET['versionId'])) {
      $versionSolicitada = trim($_GET['versionId']);
    }

    foreach ($versionesProyeccion as $version) {
      if (($versionSolicitada !== '' && (string) $version['id'] === $versionSolicitada) ||
          ($versionSolicitada === '' && $version['es_original'] === 't')) {
        $versionProyeccionId = (string) $version['id'];
        $versionProyeccionNombre = $version['nombre'];
        break;
      }
    }
    if ($versionProyeccionId === '') {
      $queryError = true;
      $mensaje = $mensajes['version_invalid'];
    }
  }
}

if (isset($modulos[$moduloId]) && $obra !== null) {
  if ($esModuloProyectado && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' &&
      isset($_POST['crear_addendum']) && !$queryError) {
    $resultadoVersion = $modulosObra->crear_version_proyeccion(
      $obraId,
      isset($_POST['nombre_addendum']) && is_string($_POST['nombre_addendum']) ? $_POST['nombre_addendum'] : ''
    );
    if (ctype_digit((string) $resultadoVersion)) {
      header("Location: obra_modulo_admin.php?obraId=" . rawurlencode($obraId) . "&modulo=" . rawurlencode($moduloId) . "&versionId=" . rawurlencode((string) $resultadoVersion));
      exit();
    }
    $mensaje = $mensajes[$resultadoVersion] ?? $mensajes['save'];
    $messageType = 'danger';
  } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['previsualizar_importacion']) && !$queryError) {
    try {
      $importPreview = obra_documentos::leer($moduloId, $_FILES['documento'] ?? array());
      if ($moduloId === 'materiales') {
        foreach ($importPreview as &$filaImportada) {
          $filaImportada['unidad_nombre'] = obra_modulos::unidad_documento($filaImportada['unidad_texto'] ?? '');
          if ($filaImportada['unidad_nombre'] === false) {
            throw new RuntimeException('No se reconoce la unidad "' . ($filaImportada['unidad_texto'] ?? '') . '" en el PDF. Revisa el documento y vuelve a intentarlo.');
          }
        }
        unset($filaImportada);
      }
      $importMessage = $importMessages['preview_ready'];
    } catch (RuntimeException $exception) {
      $importPreview = array();
      $importMessage = $exception->getMessage();
      $importMessageType = 'danger';
    }
  } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['confirmar_importacion']) && !$queryError) {
    $filasEnviadas = isset($_POST['import_rows']) && is_array($_POST['import_rows']) ? $_POST['import_rows'] : array();
    $filasValidas = true;
    $camposImportables = array(
      'materiales' => array('descripcion', 'cantidad', 'unidad_texto', 'costo_proyectado'),
      'mano_obra' => array('cargo', 'dias_estimados', 'costo_dia'),
      'equipos' => array('descripcion', 'horas_estimadas', 'tarifa_hora'),
      'admin_proyectado' => array('costo_proyectado'),
      'utilidad_proyectado' => array('costo_proyectado')
    );
    if (isset($camposImportables[$moduloId])) {
      foreach ($filasEnviadas as $filaEnviada) {
        if (!is_array($filaEnviada)) {
          $filasValidas = false;
          break;
        }
        if (!isset($filaEnviada['incluir']) || $filaEnviada['incluir'] !== '1') {
          continue;
        }
        $filaImportada = array();
        foreach ($camposImportables[$moduloId] as $campoImportable) {
          $filaImportada[$campoImportable] = isset($filaEnviada[$campoImportable]) && is_string($filaEnviada[$campoImportable])
            ? trim($filaEnviada[$campoImportable])
            : '';
        }
        $importPreview[] = $filaImportada;
      }
    }
    $resultadoImportacion = $filasValidas
      ? $modulosObra->registrar_lote($obraId, $moduloId, $importPreview, $versionProyeccionId)
      : 'invalid';
    if ($resultadoImportacion === 'ok') {
      header("Location: obra_modulo_admin.php?obraId=" . rawurlencode($obraId) . "&modulo=" . rawurlencode($moduloId) . "&versionId=" . rawurlencode($versionProyeccionId) . "&msg=imported");
      exit();
    }
    $importMessage = $mensajes[$resultadoImportacion] ?? $mensajes['save'];
    $importMessageType = 'danger';
  } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['registrar'])) {
    $resultadoRegistro = in_array($moduloId, array('ingresos', 'gastos'), true)
      ? $modulosObra->registrar($obraId, $moduloId, $_POST)
      : 'invalid';
    if ($resultadoRegistro === 'ok') {
      header("Location: obra_modulo_admin.php?obraId=" . rawurlencode($obraId) . "&modulo=" . rawurlencode($moduloId) . "&msg=success");
      exit();
    } else {
      $mensaje = $mensajes[$resultadoRegistro] ?? $mensajes['save'];
    }
  } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['actualizar_gasto'])) {
    $editingGastoId = isset($_POST['gasto_id']) && is_string($_POST['gasto_id']) ? trim($_POST['gasto_id']) : '';
    $resultadoActualizacion = $moduloId === 'gastos'
      ? $modulosObra->actualizar_gasto($obraId, $editingGastoId, $_POST)
      : 'invalid';
    if ($resultadoActualizacion === 'updated') {
      header("Location: obra_modulo_admin.php?obraId=" . rawurlencode($obraId) . "&modulo=" . rawurlencode($moduloId) . "&msg=updated");
      exit();
    }
    $mensaje = $mensajes[$resultadoActualizacion] ?? $mensajes['save'];
  } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['guardar_deduccion'])) {
    $resultadoDeduccion = $moduloId === 'ingresos'
      ? $modulosObra->registrar_deduccion_ingreso(
        $obraId,
        isset($_POST['ingreso_id']) && is_string($_POST['ingreso_id']) ? trim($_POST['ingreso_id']) : '',
        isset($_POST['tipo_deduccion']) && is_string($_POST['tipo_deduccion']) ? trim($_POST['tipo_deduccion']) : '',
        isset($_POST['porcentaje']) && is_string($_POST['porcentaje']) ? trim($_POST['porcentaje']) : '',
        isset($_POST['monto_divisa']) && is_string($_POST['monto_divisa']) ? trim($_POST['monto_divisa']) : ''
      )
      : 'invalid';
    if ($resultadoDeduccion === 'deduction_saved') {
      header("Location: obra_modulo_admin.php?obraId=" . rawurlencode($obraId) . "&modulo=ingresos&msg=deduction_saved");
      exit();
    }
    $mensaje = $mensajes[$resultadoDeduccion] ?? $mensajes['save'];
  } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['actualizar_deduccion'])) {
    $editingDeduccionId = isset($_POST['deduccion_id']) && is_string($_POST['deduccion_id']) ? trim($_POST['deduccion_id']) : '';
    $resultadoDeduccion = $moduloId === 'ingresos'
      ? $modulosObra->actualizar_deduccion_ingreso(
        $obraId,
        $editingDeduccionId,
        isset($_POST['ingreso_id']) && is_string($_POST['ingreso_id']) ? trim($_POST['ingreso_id']) : '',
        isset($_POST['tipo_deduccion']) && is_string($_POST['tipo_deduccion']) ? trim($_POST['tipo_deduccion']) : '',
        isset($_POST['porcentaje']) && is_string($_POST['porcentaje']) ? trim($_POST['porcentaje']) : '',
        isset($_POST['monto_divisa']) && is_string($_POST['monto_divisa']) ? trim($_POST['monto_divisa']) : ''
      )
      : 'invalid';
    if ($resultadoDeduccion === 'deduction_updated') {
      header("Location: obra_modulo_admin.php?obraId=" . rawurlencode($obraId) . "&modulo=ingresos&msg=deduction_updated");
      exit();
    }
    $mensaje = $mensajes[$resultadoDeduccion] ?? $mensajes['save'];
  } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['actualizar_ingreso'])) {
    $editingIngresoId = isset($_POST['ingreso_id']) && is_string($_POST['ingreso_id']) ? trim($_POST['ingreso_id']) : '';
    $resultadoActualizacion = $moduloId === 'ingresos'
      ? $modulosObra->actualizar_ingreso($obraId, $editingIngresoId, $_POST)
      : 'invalid';
    if ($resultadoActualizacion === 'income_updated') {
      header("Location: obra_modulo_admin.php?obraId=" . rawurlencode($obraId) . "&modulo=" . rawurlencode($moduloId) . "&msg=income_updated");
      exit();
    }
    $mensaje = $mensajes[$resultadoActualizacion] ?? $mensajes['save'];
  }

  if ($moduloId === 'ingresos') {
    $opciones['tipos'] = $modulosObra->obtener_opciones('tipo_ingresos');
    $opciones['deducciones'] = $modulosObra->obtener_tipos_deduccion($obra);
  } elseif ($moduloId === 'gastos') {
    $opciones['tipos'] = $modulosObra->obtener_opciones('tipo_gasto');
  } elseif ($moduloId === 'materiales') {
    $opciones['unidades'] = $modulosObra->obtener_opciones('tipo_unidad');
  }

  $registros = $modulosObra->obtener_registros(
    $obraId,
    $moduloId,
    $esModuloProyectado ? $versionProyeccionId : null
  );
  $deduccionesIngresos = $moduloId === 'ingresos'
    ? $modulosObra->obtener_deducciones_ingreso($obraId)
    : array();
  if ($registros === false || in_array(false, $opciones, true)) {
    $queryError = true;
    $registros = array();
  }
  if ($deduccionesIngresos === false) {
    $queryError = true;
    $deduccionesIngresos = array();
  }
  $deduccionEditar = null;
  if ($moduloId === 'ingresos' && $editingDeduccionId !== '') {
    $deduccionEditar = $modulosObra->obtener_deduccion_ingreso($obraId, $editingDeduccionId);
    if ($deduccionEditar === false) {
      $queryError = true;
      $mensaje = $mensajes['save'];
    } elseif ($deduccionEditar === null) {
      $editingDeduccionId = '';
      $mensaje = $mensajes['not_found'];
    }
  }
  $gastoEditar = null;
  if ($moduloId === 'gastos' && $editingGastoId !== '') {
    $gastoEditar = $modulosObra->obtener_gasto($obraId, $editingGastoId);
    if ($gastoEditar === false) {
      $queryError = true;
      $mensaje = $mensajes['save'];
    } elseif ($gastoEditar === null) {
      $editingGastoId = '';
      $mensaje = $mensajes['not_found'];
    }
  }
  $ingresoEditar = null;
  if ($moduloId === 'ingresos' && $editingIngresoId !== '') {
    $ingresoEditar = $modulosObra->obtener_ingreso($obraId, $editingIngresoId);
    if ($ingresoEditar === false) {
      $queryError = true;
      $mensaje = $mensajes['save'];
    } elseif ($ingresoEditar === null) {
      $editingIngresoId = '';
      $mensaje = $mensajes['not_found'];
    }
  }
} elseif (!isset($modulos[$moduloId])) {
  $obra = null;
}

$modulo = $modulos[$moduloId] ?? null;
$escape = function ($value) {
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$importe = function ($value) {
  return $value === null || $value === '' ? '—' : number_format((float) $value, 2, ',', '.');
};
$decimalCompacto = function ($value) {
  $formateado = number_format((float) $value, 4, ',', '.');
  $separador = strrpos($formateado, ',');
  if ($separador !== false) {
    $formateado = rtrim(rtrim($formateado, '0'), ',');
  }
  return $formateado;
};
$decimalEntrada = function ($value) {
  $formateado = rtrim(rtrim(number_format((float) $value, 4, '.', ''), '0'), '.');
  return str_replace('.', ',', $formateado);
};
$camposTotalizables = array(
  'materiales' => array('cantidad', 'costo_proyectado'),
  'mano_obra' => array('dias_estimados', 'costo_dia'),
  'equipos' => array('horas_estimadas', 'tarifa_hora'),
  'admin_proyectado' => array('costo_proyectado'),
  'utilidad_proyectado' => array('costo_proyectado')
);
$totalesProyectados = array();
if ($esModuloProyectado) {
  foreach ($camposTotalizables[$moduloId] as $campoTotal) {
    $totalesProyectados[$campoTotal] = array_sum(array_map(function ($registro) use ($campoTotal) {
      return (float) ($registro[$campoTotal] ?? 0);
    }, $registros));
  }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title><?php echo $modulo ? $escape($modulo['title']) : 'Área de obra'; ?> - Ingeniería Grupo 4</title>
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
    .obra-module-toolbar { display: flex; flex-wrap: wrap; gap: 10px; margin: 20px 0; }
    .obra-module-form { max-width: 760px; margin-bottom: 36px; padding: 24px; background: #f7f9fb; border-radius: 10px; }
    .obra-projection-version-form { max-width: 480px; margin-bottom: 20px; }
    .obra-projection-version-form .form-group { margin-bottom: 12px; }
    .obra-module-table { overflow-x: auto; }
    .obra-module-table table { min-width: 720px; }
    .obra-module-table.projected-summary-table { max-width: 420px; }
    .obra-module-table.projected-summary-table table { min-width: 0; width: 100%; }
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
              <h1 class="banner-title"><?php echo $modulo ? $escape($modulo['title']) : 'Área de obra'; ?></h1>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <section class="main-container pb-4">
    <div class="container">
      <?php if ($obra === null || $modulo === null) { ?>
        <div class="alert alert-danger" role="alert">No se encontró la obra o la sección solicitada.</div>
        <a href="obra_admin.php" class="btn btn-secondary">Volver al listado de obras</a>
      <?php } else { ?>
        <h3 class="section-sub-title"><?php echo $escape($obra['nombre']); ?></h3>
        <p><?php echo $escape($modulo['description']); ?></p>

        <div class="obra-module-toolbar">
          <a href="obra_menu_admin.php?obraId=<?php echo rawurlencode($obraId); ?><?php echo $esModuloProyectado ? '&versionId=' . rawurlencode($versionProyeccionId) : ''; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left" aria-hidden="true"></i> Menú de la obra</a>
          <a href="obra_admin.php" class="btn btn-outline-secondary">Listado de obras</a>
        </div>

        <?php if ($mensaje !== '') { ?>
          <div class="alert alert-<?php echo $escape($messageType); ?>" role="alert"><?php echo $escape($mensaje); ?></div>
        <?php } ?>
        <?php if ($queryError) { ?>
          <div class="alert alert-danger" role="alert">No se pudieron cargar los datos de esta sección. Intenta nuevamente.</div>
        <?php } ?>
        <?php if ($esModuloProyectado && !$queryError) { ?>
          <section class="obra-module-form" aria-labelledby="version-proyeccion-titulo">
            <h4 id="version-proyeccion-titulo">Versión de los proyectados</h4>
            <p class="text-muted">Versión activa: <strong><?php echo $escape($versionProyeccionNombre); ?></strong>. Consulta e importa registros sin mezclar los totales de otras versiones.</p>
            <form class="obra-projection-version-form" method="GET" action="obra_modulo_admin.php">
              <input type="hidden" name="obraId" value="<?php echo $escape($obraId); ?>">
              <input type="hidden" name="modulo" value="<?php echo $escape($moduloId); ?>">
              <div class="form-group">
                <label for="version_proyeccion_id">Versión:</label>
                <select class="form-control" id="version_proyeccion_id" name="versionId" required>
                  <?php foreach ($versionesProyeccion as $version) { ?>
                    <option value="<?php echo $escape($version['id']); ?>" <?php echo (string) $version['id'] === $versionProyeccionId ? 'selected' : ''; ?>>
                      <?php echo $escape($version['nombre']); ?>
                    </option>
                  <?php } ?>
                </select>
              </div>
              <button type="submit" class="btn btn-outline-primary">Ver versión</button>
            </form>
            <form class="obra-projection-version-form" method="POST" action="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=<?php echo rawurlencode($moduloId); ?>">
              <input type="hidden" name="version_proyeccion_id" value="<?php echo $escape($versionProyeccionId); ?>">
              <div class="form-group">
                <label for="nombre_addendum">Crear addendum:</label>
                <input class="form-control" type="text" id="nombre_addendum" name="nombre_addendum" maxlength="120" placeholder="Ej. Addendum 1" required>
              </div>
              <button type="submit" name="crear_addendum" class="btn btn-primary">Crear y seleccionar addendum</button>
            </form>
          </section>
        <?php } ?>
        <?php if ($importMessage !== '') { ?>
          <div class="alert alert-<?php echo $escape($importMessageType); ?>" role="status"><?php echo $escape($importMessage); ?></div>
        <?php } ?>

        <?php if (in_array($moduloId, array('materiales', 'equipos', 'mano_obra', 'admin_proyectado', 'utilidad_proyectado'), true)) { ?>
          <section class="obra-module-form" aria-labelledby="importar-documento-titulo">
            <h4 id="importar-documento-titulo">Importar desde documento</h4>
            <p class="text-muted">
              <?php if (in_array($moduloId, array('admin_proyectado', 'utilidad_proyectado'), true)) { ?>
                Selecciona el resumen de presupuesto en Excel. Se extraerá el monto de esta sección.
              <?php } else { ?>
                Selecciona el PDF de <?php echo $escape($modulo['title']); ?>. Podrás revisar y corregir los datos antes de guardarlos.
              <?php } ?>
            </p>
            <form method="POST" enctype="multipart/form-data" action="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=<?php echo rawurlencode($moduloId); ?>">
              <input type="hidden" name="version_proyeccion_id" value="<?php echo $escape($versionProyeccionId); ?>">
              <div class="form-group">
                <label for="documento">Documento (máximo 10 MB):</label>
                <input class="form-control" type="file" id="documento" name="documento" accept="<?php echo in_array($moduloId, array('admin_proyectado', 'utilidad_proyectado'), true) ? '.xls,.xlsx' : '.pdf'; ?>" required>
              </div>
              <button type="submit" name="previsualizar_importacion" class="btn btn-outline-primary">Leer y revisar</button>
            </form>

            <?php if (count($importPreview) > 0) {
              $camposVistaPrevia = array(
                'materiales' => array('descripcion' => 'Material', 'cantidad' => 'Cantidad', 'unidad_texto' => 'Unidad', 'costo_proyectado' => 'Costo proyectado'),
                'mano_obra' => array('cargo' => 'Cargo', 'dias_estimados' => 'Días estimados (salario día del PDF)', 'costo_dia' => 'Costo por día (costo total directo del PDF)'),
                'equipos' => array('descripcion' => 'Equipo', 'horas_estimadas' => 'Horas estimadas (días del PDF)', 'tarifa_hora' => 'Tarifa por hora (costo directo del PDF)'),
                'admin_proyectado' => array('costo_proyectado' => 'Monto proyectado (Bs.)'),
                'utilidad_proyectado' => array('costo_proyectado' => 'Monto proyectado (Bs.)')
              );
            ?>
              <h5 class="mt-4">Vista previa: <?php echo count($importPreview); ?> registro(s)</h5>
              <form method="POST" action="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=<?php echo rawurlencode($moduloId); ?>">
                <input type="hidden" name="version_proyeccion_id" value="<?php echo $escape($versionProyeccionId); ?>">
                <div class="obra-module-table">
                  <table class="table table-bordered table-striped">
                    <thead>
                      <tr><th>Importar</th><?php foreach ($camposVistaPrevia[$moduloId] as $campo => $etiqueta) { ?><th><?php echo $escape($etiqueta); ?></th><?php } ?></tr>
                    </thead>
                    <tbody>
                      <?php foreach ($importPreview as $indice => $filaImportada) { ?>
                        <tr>
                          <td><input type="checkbox" name="import_rows[<?php echo (int) $indice; ?>][incluir]" value="1" checked aria-label="Importar este registro"></td>
                          <?php foreach ($camposVistaPrevia[$moduloId] as $campo => $etiqueta) { ?>
                            <td>
                              <?php if ($campo === 'unidad_texto') { ?>
                                <input type="hidden" name="import_rows[<?php echo (int) $indice; ?>][unidad_texto]" value="<?php echo $escape($filaImportada['unidad_texto'] ?? ''); ?>">
                                <?php echo $escape($filaImportada['unidad_nombre'] ?? ''); ?>
                              <?php } else { ?>
                                <?php
                                  $valorImportado = $filaImportada[$campo] ?? '';
                                  if (in_array($campo, array('cantidad', 'dias_estimados', 'horas_estimadas'), true) && is_numeric($valorImportado)) {
                                    $valorImportado = $decimalEntrada($valorImportado);
                                  }
                                ?>
                                <input class="form-control" type="text" name="import_rows[<?php echo (int) $indice; ?>][<?php echo $escape($campo); ?>]" value="<?php echo $escape($valorImportado); ?>" required>
                              <?php } ?>
                            </td>
                          <?php } ?>
                        </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                </div>
                <button type="submit" name="confirmar_importacion" class="btn btn-primary">Confirmar e importar</button>
              </form>
            <?php } ?>
          </section>
        <?php } ?>

        <?php if (in_array($moduloId, array('ingresos', 'gastos'), true)) { ?>
        <h4><?php echo $editingGastoId !== '' ? 'Editar gasto' : ($editingIngresoId !== '' ? 'Editar ingreso' : 'Registrar información'); ?></h4>
        <form class="obra-module-form" method="POST" action="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=<?php echo rawurlencode($moduloId); ?><?php echo $editingGastoId !== '' ? '&editarGasto=' . rawurlencode($editingGastoId) : ($editingIngresoId !== '' ? '&editarIngreso=' . rawurlencode($editingIngresoId) : ''); ?>">
          <?php if ($moduloId === 'ingresos') { ?>
            <div class="form-group">
              <label for="fecha_ingreso">Fecha de ingreso:</label>
              <input class="form-control" type="date" id="fecha_ingreso" name="fecha_ingreso" value="<?php echo $escape($_POST['fecha_ingreso'] ?? ($ingresoEditar['fecha_ingreso'] ?? '')); ?>" max="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="form-group">
              <label for="tipo_ingresos_id">Tipo de ingreso:</label>
              <select class="form-control" id="tipo_ingresos_id" name="tipo_ingresos_id" required>
                <option value="" disabled <?php echo empty($_POST['tipo_ingresos_id']) && empty($ingresoEditar['tipo_ingresos_id']) ? 'selected' : ''; ?>>Seleccione</option>
                <?php foreach (is_array($opciones['tipos'] ?? null) ? $opciones['tipos'] : array() as $option) { ?>
                  <option value="<?php echo $escape($option['id']); ?>" <?php echo (string) ($_POST['tipo_ingresos_id'] ?? ($ingresoEditar['tipo_ingresos_id'] ?? '')) === (string) $option['id'] ? 'selected' : ''; ?>><?php echo $escape($option['nombre']); ?></option>
                <?php } ?>
              </select>
            </div>
            <div class="form-group">
              <label for="monto_bruto">Monto bruto (Bs.):</label>
              <input class="form-control" type="text" inputmode="decimal" id="monto_bruto" name="monto_bruto" maxlength="16" pattern="[0-9]+([,][0-9]{1,2})?" value="<?php echo $escape($_POST['monto_bruto'] ?? str_replace('.', ',', (string) ($ingresoEditar['monto_bruto'] ?? ''))); ?>" autocomplete="off" required disabled>
            </div>
            <div class="form-group">
              <label for="tasa_bcv">Tasa BCV:</label>
              <input class="form-control" type="text" id="tasa_bcv" value="" readonly aria-describedby="ingreso_tasa_estado">
            </div>
            <div class="form-group">
              <label for="reconversion">Reconversión:</label>
              <input class="form-control" type="text" id="reconversion" value="" readonly>
              <small id="ingreso_tasa_estado" class="form-text text-muted" role="status" aria-live="polite">Selecciona la fecha del ingreso para habilitar el monto en bolívares.</small>
            </div>
          <?php } elseif ($moduloId === 'gastos') { ?>
            <div class="form-group">
              <label for="tipo_gasto_id">Tipo de gasto:</label>
              <select class="form-control" id="tipo_gasto_id" name="tipo_gasto_id" required>
                <option value="" disabled <?php echo empty($_POST['tipo_gasto_id']) && empty($gastoEditar['tipo_gasto_id']) ? 'selected' : ''; ?>>Seleccione</option>
                <?php foreach (is_array($opciones['tipos'] ?? null) ? $opciones['tipos'] : array() as $option) { ?>
                  <option value="<?php echo $escape($option['id']); ?>" <?php echo (string) ($_POST['tipo_gasto_id'] ?? ($gastoEditar['tipo_gasto_id'] ?? '')) === (string) $option['id'] ? 'selected' : ''; ?>><?php echo $escape($option['nombre']); ?></option>
                <?php } ?>
              </select>
            </div>
            <div class="form-group">
              <label for="fecha_gasto">Fecha del gasto:</label>
              <input class="form-control" type="date" id="fecha_gasto" name="fecha_gasto" value="<?php echo $escape($_POST['fecha_gasto'] ?? ($gastoEditar['fecha_gasto'] ?? '')); ?>" max="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="form-group">
              <label for="monto_bruto_bs">Monto bruto (Bs.):</label>
              <input class="form-control" type="text" inputmode="decimal" id="monto_bruto_bs" name="monto_bruto_bs" maxlength="16" pattern="[0-9]+([,][0-9]{1,2})?" value="<?php echo $escape($_POST['monto_bruto_bs'] ?? str_replace('.', ',', (string) ($gastoEditar['monto_bruto_bs'] ?? ''))); ?>" autocomplete="off" required disabled>
            </div>
            <div class="form-group">
              <label for="monto_bruto_dolares">Monto bruto (USD):</label>
              <input class="form-control" type="text" id="monto_bruto_dolares" value="" readonly aria-describedby="gasto_tasa_estado">
              <small id="gasto_tasa_estado" class="form-text text-muted" role="status" aria-live="polite">Selecciona la fecha del gasto para habilitar el monto en bolívares.</small>
            </div>
            <div class="form-group form-check">
              <input class="form-check-input" type="checkbox" id="fiscal" name="fiscal" value="1" <?php echo (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? isset($_POST['fiscal']) : (isset($gastoEditar['fiscal']) && $gastoEditar['fiscal'] === 't')) ? 'checked' : ''; ?>>
              <label class="form-check-label" for="fiscal">Gasto fiscal</label>
            </div>
          <?php } ?>
          <?php if ($editingGastoId !== '') { ?>
            <input type="hidden" name="gasto_id" value="<?php echo $escape($editingGastoId); ?>">
            <button type="submit" name="actualizar_gasto" class="btn btn-primary">Guardar cambios</button>
            <a href="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=<?php echo rawurlencode($moduloId); ?>" class="btn btn-outline-secondary">Cancelar</a>
          <?php } elseif ($editingIngresoId !== '') { ?>
            <input type="hidden" name="ingreso_id" value="<?php echo $escape($editingIngresoId); ?>">
            <button type="submit" name="actualizar_ingreso" class="btn btn-primary">Guardar cambios</button>
            <a href="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=<?php echo rawurlencode($moduloId); ?>" class="btn btn-outline-secondary">Cancelar</a>
          <?php } else { ?>
            <button type="submit" name="registrar" class="btn btn-primary">Registrar</button>
          <?php } ?>
        </form>
        <?php } ?>

        <h4>Registros de <?php echo $escape($modulo['title']); ?><?php echo $esModuloProyectado ? ' - ' . $escape($versionProyeccionNombre) : ''; ?></h4>
        <?php if (!$queryError && count($registros) === 0) { ?>
          <p class="text-muted">Todavía no hay información registrada en esta sección.</p>
        <?php } elseif (!$queryError) { ?>
          <div class="obra-module-table<?php echo in_array($moduloId, array('admin_proyectado', 'utilidad_proyectado'), true) ? ' projected-summary-table' : ''; ?>">
            <table class="table table-bordered table-striped" <?php echo $esModuloProyectado ? 'id="tabla-proyectados"' : ''; ?>>
              <thead>
                <tr>
                  <?php foreach ($modulo['columns'] as $indiceColumna => $label) { ?>
                    <th>
                      <?php if ($esModuloProyectado) { ?>
                        <button type="button" class="btn btn-link p-0 projected-sort" data-column="<?php echo (int) array_search($indiceColumna, array_keys($modulo['columns']), true); ?>" data-numeric="<?php echo isset($totalesProyectados[$indiceColumna]) ? 'true' : 'false'; ?>" aria-sort="none"><?php echo $escape($label); ?> <span aria-hidden="true">↕</span></button>
                      <?php } else { ?>
                        <?php echo $escape($label); ?>
                      <?php } ?>
                    </th>
                  <?php } ?>
                  <?php if (!empty($modulo['editable'])) { ?><th>Acciones</th><?php } ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($registros as $registro) { ?>
                  <tr>
                    <?php foreach ($modulo['columns'] as $field => $label) {
                      $valor = $registro[$field] ?? null;
                      $valorOrden = $valor === null ? '' : (string) $valor;
                      if ($field === 'fiscal') {
                        $valor = $valor === null ? '—' : ($valor === 't' ? 'Sí' : 'No');
                      } elseif ($moduloId === 'materiales' && $field === 'cantidad' && $valor !== null && $valor !== '') {
                        $valor = $decimalCompacto($valor);
                      } elseif ($field === 'monto_bruto_dolares' && $valor !== null && $valor !== '') {
                        $valor = rtrim(rtrim(number_format((float) $valor, 8, ',', '.'), '0'), ',');
                        $separadorDecimal = strrpos($valor, ',');
                        if ($separadorDecimal === false) {
                          $valor .= ',00';
                        } elseif (strlen($valor) - $separadorDecimal - 1 < 2) {
                          $valor .= str_repeat('0', 2 - (strlen($valor) - $separadorDecimal - 1));
                        }
                      } elseif ($field === 'reconversion' && $valor !== null && $valor !== '') {
                        $valor = rtrim(rtrim(number_format((float) $valor, 8, ',', '.'), '0'), ',');
                        $separadorDecimal = strrpos($valor, ',');
                        if ($separadorDecimal === false) {
                          $valor .= ',00';
                        } elseif (strlen($valor) - $separadorDecimal - 1 < 2) {
                          $valor .= str_repeat('0', 2 - (strlen($valor) - $separadorDecimal - 1));
                        }
                      } elseif ($field === 'tasa_bcv' && $valor !== null && $valor !== '') {
                        $valor = number_format((float) $valor, 4, ',', '.');
                      } elseif (in_array($field, array('monto_bruto', 'tasa_bcv', 'reconversion', 'monto_bruto_bs', 'monto_bruto_dolares', 'costo_unitario', 'costo_proyectado', 'costo_dia', 'tarifa_hora'), true)) {
                        $valor = $importe($valor);
                      } elseif (in_array($field, array('fecha_ingreso', 'fecha_gasto'), true) && $valor !== null) {
                        $valor = date('d/m/Y', strtotime($valor));
                      }
                    ?>
                      <td<?php echo $esModuloProyectado ? ' data-sort-value="' . $escape($valorOrden) . '"' : ''; ?>><?php echo $escape($valor === null || $valor === '' ? '—' : $valor); ?></td>
                    <?php } ?>
                    <?php if (!empty($modulo['editable'])) { ?>
                      <td><a href="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=<?php echo rawurlencode($moduloId); ?>&<?php echo $moduloId === 'ingresos' ? 'editarIngreso=' : 'editarGasto='; ?><?php echo rawurlencode($registro['id']); ?>" style="color: green" aria-label="Editar <?php echo $moduloId === 'ingresos' ? 'ingreso' : 'gasto'; ?>" title="Editar <?php echo $moduloId === 'ingresos' ? 'ingreso' : 'gasto'; ?>"><i class="fas fa-edit" aria-hidden="true"></i></a></td>
                    <?php } ?>
                  </tr>
                <?php } ?>
              </tbody>
              <?php if ($esModuloProyectado) { ?>
                <tfoot>
                  <tr>
                    <?php if (count($modulo['columns']) === 1) {
                      $campoTotalUnico = array_key_first($modulo['columns']);
                    ?>
                      <th>Total proyectado: <?php echo $escape($importe($totalesProyectados[$campoTotalUnico] ?? 0)); ?> Bs.</th>
                    <?php } else { ?>
                    <?php foreach ($modulo['columns'] as $campo => $etiqueta) { ?>
                      <th>
                        <?php if ($campo === 'descripcion' || $campo === 'cargo') { ?>
                          Totales
                        <?php } elseif (isset($totalesProyectados[$campo])) { ?>
                          <?php echo $escape($campo === 'cantidad' || $campo === 'dias_estimados' || $campo === 'horas_estimadas'
                            ? $decimalCompacto($totalesProyectados[$campo])
                            : $importe($totalesProyectados[$campo]) . ' Bs.'); ?>
                        <?php } ?>
                      </th>
                    <?php } ?>
                    <?php } ?>
                  </tr>
                </tfoot>
              <?php } ?>
            </table>
          </div>
        <?php } ?>
        <?php if ($moduloId === 'ingresos' && !$queryError) { ?>
          <section class="mt-5" aria-labelledby="deducciones-ingreso-titulo">
            <h4 id="deducciones-ingreso-titulo">Deducciones de ingresos</h4>
            <p class="text-muted">Se muestran únicamente deducciones activas y aplicables según la configuración de esta obra. Los montos se calculan con el porcentaje y los valores BCV del ingreso seleccionado.</p>
            <?php if (count($registros) === 0) { ?>
              <div class="alert alert-info" role="status">Registra primero un ingreso para poder asociarle deducciones.</div>
            <?php } elseif (count($opciones['deducciones'] ?? array()) === 0) { ?>
              <div class="alert alert-info" role="status">No hay tipos de deducción activos que apliquen a la configuración de esta obra.</div>
            <?php } else { ?>
              <form class="obra-module-form" method="POST" action="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=ingresos">
                <div class="form-group">
                  <label for="deduccion_ingreso_id">Ingreso:</label>
                  <select class="form-control" id="deduccion_ingreso_id" name="ingreso_id" required>
                    <option value="" disabled <?php echo empty($_POST['ingreso_id']) && $deduccionEditar === null ? 'selected' : ''; ?>>Seleccione un ingreso</option>
                    <?php foreach ($registros as $registro) { ?>
                      <option value="<?php echo $escape($registro['id']); ?>"
                        data-monto-bs="<?php echo $escape($registro['monto_bruto']); ?>"
                        data-tasa="<?php echo $escape($registro['tasa_bcv']); ?>"
                        <?php echo (string) ($_POST['ingreso_id'] ?? ($deduccionEditar['ingreso_id'] ?? '')) === (string) $registro['id'] ? 'selected' : ''; ?>>
                        <?php echo $escape(date('d/m/Y', strtotime($registro['fecha_ingreso'])) . ' - ' . $registro['tipo'] . ' - Bs. ' . number_format((float) $registro['monto_bruto'], 2, ',', '.')); ?>
                      </option>
                    <?php } ?>
                  </select>
                </div>
                <div class="form-group">
                  <label for="tipo_deduccion">Tipo de deducción:</label>
                  <select class="form-control" id="tipo_deduccion" name="tipo_deduccion" required>
                    <option value="" disabled <?php echo empty($_POST['tipo_deduccion']) && $deduccionEditar === null ? 'selected' : ''; ?>>Seleccione una deducción</option>
                    <?php foreach ($opciones['deducciones'] as $deduccion) { ?>
                      <option value="<?php echo $escape($deduccion['id']); ?>" <?php echo (string) ($_POST['tipo_deduccion'] ?? ($deduccionEditar['tipo_deduccion'] ?? '')) === (string) $deduccion['id'] ? 'selected' : ''; ?>><?php echo $escape($deduccion['tipo_deduccion']); ?></option>
                    <?php } ?>
                  </select>
                </div>
                <div class="form-group">
                  <label for="porcentaje_deduccion">Porcentaje:</label>
                  <input class="form-control" type="text" inputmode="decimal" id="porcentaje_deduccion" name="porcentaje" maxlength="8" pattern="[0-9]+([,][0-9]{1,4})?" value="<?php echo $escape($_POST['porcentaje'] ?? ($deduccionEditar !== null ? number_format((float) $deduccionEditar['porcentaje'], 4, ',', '') : '')); ?>" autocomplete="off" aria-describedby="deduccion_entrada_ayuda">
                </div>
                <div class="form-group">
                  <label for="monto_deduccion_divisa">Monto de deducción en divisa (USD):</label>
                  <input class="form-control" type="text" inputmode="decimal" id="monto_deduccion_divisa" name="monto_divisa" maxlength="23" pattern="[0-9]+([,][0-9]{1,8})?" value="<?php echo $escape($_POST['monto_divisa'] ?? ''); ?>" autocomplete="off" aria-describedby="deduccion_entrada_ayuda">
                </div>
                <small id="deduccion_entrada_ayuda" class="form-text text-muted">Ingresa el porcentaje o el monto en divisa. Al escribir en uno, el otro se borrará.</small>
                <div class="form-group">
                  <label for="monto_deduccion_bs">Monto de deducción (Bs.):</label>
                  <input class="form-control" type="text" id="monto_deduccion_bs" readonly>
                  <small id="deduccion_calculo_estado" class="form-text text-muted" role="status" aria-live="polite">Ingresa un porcentaje o un monto en divisa; el otro campo se mantendrá vacío.</small>
                </div>
                <?php if ($editingDeduccionId !== '' && $deduccionEditar !== null) { ?>
                  <input type="hidden" name="deduccion_id" value="<?php echo $escape($editingDeduccionId); ?>">
                  <button type="submit" name="actualizar_deduccion" class="btn btn-primary">Guardar cambios</button>
                  <a href="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=ingresos" class="btn btn-outline-secondary">Cancelar</a>
                <?php } else { ?>
                  <button type="submit" name="guardar_deduccion" class="btn btn-primary">Registrar deducción</button>
                <?php } ?>
              </form>
            <?php } ?>

            <h5 class="mt-4">Deducciones registradas</h5>
            <?php if (count($deduccionesIngresos) === 0) { ?>
              <p class="text-muted">Todavía no hay deducciones registradas para los ingresos de esta obra.</p>
            <?php } else { ?>
              <div class="obra-module-table">
                <table class="table table-bordered table-striped">
                  <thead>
                    <tr>
                      <th>Ingreso asociado</th>
                      <th>Fecha del ingreso</th>
                      <th>Tipo de deducción</th>
                      <th>Porcentaje</th>
                      <th>Monto (USD)</th>
                      <th>Monto deducido (Bs.)</th>
                      <th>Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($deduccionesIngresos as $deduccion) { ?>
                      <tr>
                        <td><?php echo $escape('#' . $deduccion['ingreso_id'] . ' - ' . $deduccion['tipo_ingreso'] . ' - Bs. ' . number_format((float) $deduccion['monto_bruto'], 2, ',', '.')); ?></td>
                        <td><?php echo $escape(date('d/m/Y', strtotime($deduccion['fecha_ingreso']))); ?></td>
                        <td><?php echo $escape($deduccion['tipo_deduccion']); ?></td>
                        <td><?php echo $escape(number_format((float) $deduccion['porcentaje'], 4, ',', '.') . '%'); ?></td>
                        <td><?php echo $escape(number_format((float) $deduccion['monto_divisa'], 8, ',', '.')); ?></td>
                        <td><?php echo $escape(number_format((float) $deduccion['monto_deducciones_bs'], 2, ',', '.')); ?></td>
                        <td><a href="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=ingresos&editarDeduccion=<?php echo rawurlencode($deduccion['id']); ?>" style="color: green" aria-label="Editar deducción del ingreso <?php echo $escape($deduccion['ingreso_id']); ?>" title="Editar deducción"><i class="fas fa-edit" aria-hidden="true"></i></a></td>
                      </tr>
                    <?php } ?>
                  </tbody>
                </table>
              </div>
            <?php } ?>
          </section>
        <?php } ?>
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
  <?php if ($moduloId === 'gastos') { ?>
    <script src="../js/formulario_gasto.js"></script>
  <?php } elseif ($moduloId === 'ingresos') { ?>
    <script src="../js/formulario_ingreso.js"></script>
    <script src="../js/deducciones_ingreso.js?v=<?php echo rawurlencode((string) filemtime(dirname(__DIR__) . '/js/deducciones_ingreso.js')); ?>"></script>
  <?php } ?>
  <?php if ($esModuloProyectado) { ?>
    <script>
      document.querySelectorAll('.projected-sort').forEach(function (button) {
        button.addEventListener('click', function () {
          var table = document.getElementById('tabla-proyectados');
          var body = table.querySelector('tbody');
          var columnIndex = Number(button.dataset.column);
          var ascending = button.dataset.direction !== 'ascending';
          var rows = Array.prototype.slice.call(body.querySelectorAll('tr'));
          rows.sort(function (left, right) {
            var leftValue = left.children[columnIndex].dataset.sortValue || '';
            var rightValue = right.children[columnIndex].dataset.sortValue || '';
            var comparison = button.dataset.numeric === 'true'
              ? Number(leftValue) - Number(rightValue)
              : leftValue.localeCompare(rightValue, 'es', {numeric: true, sensitivity: 'base'});
            return ascending ? comparison : -comparison;
          });
          rows.forEach(function (row) {
            body.appendChild(row);
          });
          table.querySelectorAll('.projected-sort').forEach(function (sortButton) {
            sortButton.dataset.direction = '';
            sortButton.setAttribute('aria-sort', 'none');
            sortButton.querySelector('span').textContent = '↕';
          });
          button.dataset.direction = ascending ? 'ascending' : 'descending';
          button.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');
          button.querySelector('span').textContent = ascending ? '↑' : '↓';
        });
      });
    </script>
  <?php } ?>
</body>
</html>
