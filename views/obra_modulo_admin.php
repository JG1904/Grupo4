<?php
include "../bd/sesion.php";
include "../bd/obra_modulos.php";
include_once "../bd/obra_documentos.php";
include_once "../bd/obra_gasto_documentos.php";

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
    'columns' => array('fecha_gasto' => 'Fecha', 'tipo' => 'Tipo de gasto', 'tipo_etapa' => 'Etapa', 'proveedor_nombre' => 'Proveedor', 'monto_bruto_bs' => 'Monto registrado (Bs.)', 'monto_bruto_dolares' => 'Monto (USD)', 'fiscal' => 'Fiscal', 'estado_libro' => 'Cruce')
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
  'duplicate' => 'Ya existe una configuración para ese tipo de deducción en esta obra. Edita la existente.',
  'required' => 'Completa todos los campos obligatorios.',
  'import_required' => 'En cada gasto seleccionado, completa el monto y el tipo de gasto. Excluye los movimientos sin datos suficientes.',
  'invalid' => 'Revisa los datos ingresados y sus formatos.',
  'version_exists' => 'Ya existe un addendum con ese nombre en esta obra.',
  'version_invalid' => 'Selecciona una versión válida de la proyección.',
  'save' => 'No se pudo guardar el registro. Verifica los datos e inténtalo nuevamente.',
  'rate_unavailable' => 'No se encontró la tasa oficial BCV para esa fecha o no fue posible consultarla. Intenta nuevamente.',
  'import_rate_unavailable' => 'No se pudo consultar la tasa BCV de una o más fechas; no se guardó ningún gasto.',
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
$baseIngresosDeducciones = array('total_bs' => '0', 'total_divisa' => '0');
$totalDeduccionesUSD = 0;
$totalDeduccionesBs = 0;
$editingGastoId = isset($_GET['editarGasto']) && is_string($_GET['editarGasto']) ? trim($_GET['editarGasto']) : '';
$editingIngresoId = isset($_GET['editarIngreso']) && is_string($_GET['editarIngreso']) ? trim($_GET['editarIngreso']) : '';
$editingDeduccionId = isset($_GET['editarDeduccion']) && is_string($_GET['editarDeduccion']) ? trim($_GET['editarDeduccion']) : '';
$importPreview = array();
$gastoImportPreview = null;
$gastoImportToken = '';
$gastoImportRows = isset($_POST['gasto_rows']) && is_array($_POST['gasto_rows']) ? $_POST['gasto_rows'] : array();
$haySeleccionGastoPublicada = isset($_POST['confirmar_importacion_gastos']);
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
  // Determinar si la obra es de contratación privada
  $esObraPrivada = false;
  if (isset($obra['tipo_contratacion'])) {
    $esObraPrivada = (strtoupper(trim((string)$obra['tipo_contratacion'])) === 'PRIVADA');
  } elseif (isset($obra['es_privada'])) {
    $esObraPrivada = ($obra['es_privada'] === 't' || $obra['es_privada'] === true || $obra['es_privada'] === '1');
  } elseif (isset($obra['es_publico'])) {
    // Si la obra no es pública ('t'), se considera privada
    $esObraPrivada = ($obra['es_publico'] !== 't' && $obra['es_publico'] !== true && $obra['es_publico'] !== '1');
  }

  // Cargar opciones y registros
  if ($moduloId === 'ingresos') {
    $rawOpcionesIngreso = $modulosObra->obtener_opciones('tipo_ingresos');
    
    // Si la obra es privada, filtramos los anticipos de 20% y 50% de las opciones de ingreso
    if ($esObraPrivada && is_array($rawOpcionesIngreso)) {
      $opciones['tipos'] = array_values(array_filter($rawOpcionesIngreso, function($opt) {
        $nombreOpt = strtoupper(trim((string)($opt['nombre'] ?? '')));
        return (strpos($nombreOpt, '20%') === false && strpos($nombreOpt, '50%') === false);
      }));
    } else {
      $opciones['tipos'] = $rawOpcionesIngreso;
    }

    $opciones['deducciones'] = $modulosObra->obtener_tipos_deduccion($obra);
  } elseif ($moduloId === 'gastos') {
    $opciones['tipos'] = $modulosObra->obtener_opciones('tipo_gasto');
    $opciones['etapas'] = $modulosObra->obtener_opciones('tipo_etapa');
    $opciones['reglas_gasto'] = $modulosObra->obtener_clasificaciones_gasto();
  } elseif ($moduloId === 'materiales') {
    $opciones['unidades'] = $modulosObra->obtener_opciones('tipo_unidad');
  }

  $registros = $modulosObra->obtener_registros(
    $obraId,
    $moduloId,
    $esModuloProyectado ? $versionProyeccionId : null
  );

  // Detectar anticipos cargados con monto mayor a 0
  $anticiposRegistrados = array(
    'ANTICIPO-50%' => false,
    'ANTICIPO-20%' => false
  );
  if ($moduloId === 'ingresos' && is_array($registros)) {
    foreach ($registros as $registroIngreso) {
      $tipoIngresoStr = strtoupper(trim((string) ($registroIngreso['tipo'] ?? '')));
      $montoBrutoIngreso = (float) ($registroIngreso['monto_bruto'] ?? 0);
      if (isset($anticiposRegistrados[$tipoIngresoStr]) && $montoBrutoIngreso > 0) {
        $anticiposRegistrados[$tipoIngresoStr] = true;
      }
    }
  }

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
  } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $moduloId === 'gastos' && isset($_POST['previsualizar_gastos']) && !$queryError) {
    try {
      $gastoImportPreview = obra_gasto_documentos::leer(
        $_FILES['reporte_obra'] ?? array(),
        $_FILES['libro_compras'] ?? array()
      );
      $reglasGasto = $modulosObra->obtener_clasificaciones_gasto();
      if ($reglasGasto === false) {
        throw new RuntimeException('No se pudieron cargar las reglas de clasificación. Inténtalo nuevamente.');
      }
      foreach ($gastoImportPreview['registros'] as &$registroGasto) {
        $claveNormalizada = obra_modulos::normalizar_clave_clasificacion($registroGasto['clave_regla']);
        $reglaGasto = $reglasGasto[$claveNormalizada] ?? null;
        if ($reglaGasto !== null) {
          $registroGasto['tipo_gasto_sugerido'] = $reglaGasto['tipo_gasto_id'];
        }
      }
      unset($registroGasto);

      if (!isset($_SESSION['obra_gasto_importaciones']) || !is_array($_SESSION['obra_gasto_importaciones'])) {
        $_SESSION['obra_gasto_importaciones'] = array();
      }
      foreach ($_SESSION['obra_gasto_importaciones'] as $tokenExistente => $importacionExistente) {
        if (!is_array($importacionExistente) || ($importacionExistente['expira'] ?? 0) < time()) {
          unset($_SESSION['obra_gasto_importaciones'][$tokenExistente]);
        }
      }
      $gastoImportToken = bin2hex(random_bytes(32));
      $_SESSION['obra_gasto_importaciones'][$gastoImportToken] = array(
        'obra_id' => (string) $obraId,
        'expira' => time() + 1800,
        'datos' => $gastoImportPreview
      );
      $importMessage = $importMessages['preview_ready'];
    } catch (RuntimeException $exception) {
      $gastoImportPreview = null;
      $importMessage = $exception->getMessage();
      $importMessageType = 'danger';
    } catch (Throwable $exception) {
      error_log('No se pudo preparar la importación de gastos: ' . $exception->getMessage());
      $gastoImportPreview = null;
      $importMessage = $mensajes['save'];
      $importMessageType = 'danger';
    }
  } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $moduloId === 'gastos' && isset($_POST['cancelar_importacion_gastos'])) {
    $tokenCancelado = isset($_POST['gasto_import_token']) && is_string($_POST['gasto_import_token']) ? $_POST['gasto_import_token'] : '';
    if (isset($_SESSION['obra_gasto_importaciones'][$tokenCancelado])) {
      unset($_SESSION['obra_gasto_importaciones'][$tokenCancelado]);
    }
  } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $moduloId === 'gastos' && isset($_POST['confirmar_importacion_gastos']) && !$queryError) {
    $gastoImportToken = isset($_POST['gasto_import_token']) && is_string($_POST['gasto_import_token']) ? $_POST['gasto_import_token'] : '';
    $importacionGuardada = $_SESSION['obra_gasto_importaciones'][$gastoImportToken] ?? null;
    if (!preg_match('/^[a-f0-9]{64}$/', $gastoImportToken) || !is_array($importacionGuardada) ||
        (string) ($importacionGuardada['obra_id'] ?? '') !== (string) $obraId ||
        ($importacionGuardada['expira'] ?? 0) < time()) {
      if (isset($_SESSION['obra_gasto_importaciones'][$gastoImportToken])) {
        unset($_SESSION['obra_gasto_importaciones'][$gastoImportToken]);
      }
      $importMessage = 'La vista previa venció o no corresponde a esta obra. Vuelve a cargar los documentos.';
      $importMessageType = 'danger';
    } else {
      $gastoImportPreview = $importacionGuardada['datos'];
      $selecciones = array();
      $filasPublicadas = isset($_POST['gasto_rows']) && is_array($_POST['gasto_rows']) ? $_POST['gasto_rows'] : array();
      $filasValidas = true;
      foreach ($filasPublicadas as $indice => $filaPublicada) {
        if (!is_string($indice) && !is_int($indice) || !ctype_digit((string) $indice) ||
            !isset($gastoImportPreview['registros'][(int) $indice]) || !is_array($filaPublicada)) {
          $filasValidas = false;
          break;
        }
        if (($filaPublicada['incluir'] ?? '') !== '1') {
          continue;
        }
        $fila = $gastoImportPreview['registros'][(int) $indice];
        foreach (array('tipo_etapa_id', 'tipo_gasto_id', 'fiscal', 'monto_bruto_bs', 'guardar_regla', 'clave_regla') as $campoGasto) {
          $fila[$campoGasto] = isset($filaPublicada[$campoGasto]) && is_string($filaPublicada[$campoGasto])
            ? trim($filaPublicada[$campoGasto])
            : '';
        }
        $fila['fecha_gasto'] = $fila['fecha'];
        $selecciones[] = $fila;
      }
      if (!$filasValidas) {
        $resultadoGastoImportado = 'invalid';
      } elseif (count($selecciones) === 0) {
        $resultadoGastoImportado = 'empty_selection';
      } else {
        $hayDatosObligatoriosVacios = false;
        foreach ($selecciones as $filaSeleccionada) {
          if ($filaSeleccionada['monto_bruto_bs'] === '' || $filaSeleccionada['tipo_gasto_id'] === '' ||
              $filaSeleccionada['fiscal'] === '') {
            $hayDatosObligatoriosVacios = true;
            break;
          }
        }
        $resultadoGastoImportado = $hayDatosObligatoriosVacios
          ? 'import_required'
          : $modulosObra->registrar_gastos_importados($obraId, $selecciones);
      }
      if ($resultadoGastoImportado === 'ok') {
        unset($_SESSION['obra_gasto_importaciones'][$gastoImportToken]);
        header("Location: obra_modulo_admin.php?obraId=" . rawurlencode($obraId) . "&modulo=gastos&msg=imported");
        exit();
      }
      $importMessage = $resultadoGastoImportado === 'rate_unavailable'
        ? $mensajes['import_rate_unavailable']
        : ($resultadoGastoImportado === 'empty_selection'
          ? 'Selecciona al menos un gasto para importar.'
          : ($mensajes[$resultadoGastoImportado] ?? $mensajes['save']));
      $importMessageType = 'danger';
    }
    if ($gastoImportPreview === null && is_array($importacionGuardada['datos'] ?? null)) {
      $gastoImportPreview = $importacionGuardada['datos'];
    }
  } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['previsualizar_importacion']) && !$queryError) {
    try {
      $importPreview = obra_documentos::leer($moduloId, $_FILES['documento'] ?? array());
      
      if ($moduloId === 'materiales') {
        $importPreview = array_values(array_filter($importPreview, function ($fila) {
          $descripcion = trim((string)($fila['descripcion'] ?? $fila['material'] ?? ''));
          if ($descripcion === '') {
            return false; 
          }

          $parseNum = function($val) {
            if (is_numeric($val)) {
              return (float) $val;
            }
            if (is_string($val)) {
              $clean = trim(str_replace(array('Bs.', 'USD', '$', ' '), '', $val));
              if (strpos($clean, '.') !== false && strpos($clean, ',') !== false) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
              } elseif (strpos($clean, ',') !== false) {
                $clean = str_replace(',', '.', $clean);
              }
              return is_numeric($clean) ? (float) $clean : 0.0;
            }
            return 0.0;
          };

          $cantVal = $fila['cantidad'] ?? $fila['cant'] ?? 0;
          $cantidad = $parseNum($cantVal);

          $costoVal = 0;
          $posiblesClavesCosto = array('costo_proyectado', 'costo_directo', 'costo_total', 'monto', 'costo', 'costo_unitario');
          foreach ($posiblesClavesCosto as $clave) {
            if (isset($fila[$clave]) && $fila[$clave] !== '' && $fila[$clave] !== null) {
              $costoVal = $fila[$clave];
              break;
            }
          }
          $costo = $parseNum($costoVal);

          if ($costo <= 0 && $cantidad <= 0) {
            return false;
          }

          return true;
        }));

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
    $tipoDeduccionIdSeleccionado = isset($_POST['tipo_deduccion']) && is_string($_POST['tipo_deduccion']) ? trim($_POST['tipo_deduccion']) : '';
    
    // Obtener nombre del tipo de deducción seleccionado
    $nombreDeduccionSeleccionada = '';
    if (is_array($opciones['deducciones'] ?? null)) {
      foreach ($opciones['deducciones'] as $dOpt) {
        if ((string)$dOpt['id'] === $tipoDeduccionIdSeleccionado) {
          $nombreDeduccionSeleccionada = strtoupper($dOpt['tipo_deduccion']);
          break;
        }
      }
    }

    $deduccionesRegistradasActuales = $modulosObra->obtener_deducciones_ingreso($obraId);
    $patenteRegistrada = false;
    if (is_array($deduccionesRegistradasActuales)) {
      foreach ($deduccionesRegistradasActuales as $dExistente) {
        $nombreDedExistente = strtoupper($dExistente['tipo_deduccion'] ?? '');
        $montoDedExistente = (float) ($dExistente['monto_deducciones_bs'] ?? 0);
        if (strpos($nombreDedExistente, 'PATENTE') !== false && $montoDedExistente > 0) {
          $patenteRegistrada = true;
          break;
        }
      }
    }

    $errorAnticipoRequerido = false;
    if (strpos($nombreDeduccionSeleccionada, 'HT') !== false && !$patenteRegistrada) {
      $errorAnticipoRequerido = true;
      $mensaje = 'No se puede registrar la deducción HT porque requiere que exista una Patente registrada previamente en la obra.';
    } elseif (strpos($nombreDeduccionSeleccionada, '50%') !== false && empty($anticiposRegistrados['ANTICIPO-50%'])) {
      $errorAnticipoRequerido = true;
      $mensaje = 'No se puede registrar esta deducción porque requiere que exista un ingreso de Anticipo 50% registrado.';
    } elseif (strpos($nombreDeduccionSeleccionada, '20%') !== false && empty($anticiposRegistrados['ANTICIPO-20%'])) {
      $errorAnticipoRequerido = true;
      $mensaje = 'No se puede registrar esta deducción porque requiere que exista un ingreso de Anticipo 20% registrado.';
    }

    if ($errorAnticipoRequerido) {
      $messageType = 'danger';
    } else {
      $resultadoDeduccion = $moduloId === 'ingresos'
        ? $modulosObra->registrar_deduccion_ingreso(
          $obraId,
          $tipoDeduccionIdSeleccionado,
          isset($_POST['porcentaje']) && is_string($_POST['porcentaje']) ? trim($_POST['porcentaje']) : '',
          isset($_POST['monto_divisa']) && is_string($_POST['monto_divisa']) ? trim($_POST['monto_divisa']) : ''
        )
        : 'invalid';
      if ($resultadoDeduccion === 'deduction_saved') {
        header("Location: obra_modulo_admin.php?obraId=" . rawurlencode($obraId) . "&modulo=ingresos&msg=deduction_saved");
        exit();
      }
      $mensaje = $mensajes[$resultadoDeduccion] ?? $mensajes['save'];
      $messageType = 'danger';
    }
  } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['actualizar_deduccion'])) {
    $editingDeduccionId = isset($_POST['deduccion_id']) && is_string($_POST['deduccion_id']) ? trim($_POST['deduccion_id']) : '';
    $resultadoDeduccion = $moduloId === 'ingresos'
      ? $modulosObra->actualizar_deduccion_ingreso(
        $obraId,
        $editingDeduccionId,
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

  $deduccionesIngresos = $moduloId === 'ingresos'
    ? $modulosObra->obtener_deducciones_ingreso($obraId)
    : array();
  $baseIngresosDeducciones = $moduloId === 'ingresos'
    ? $modulosObra->obtener_base_ingresos($obraId)
    : $baseIngresosDeducciones;
  if ($registros === false || in_array(false, $opciones, true)) {
    $queryError = true;
    $registros = array();
  }
  if ($deduccionesIngresos === false) {
    $queryError = true;
    $deduccionesIngresos = array();
  }
  if ($baseIngresosDeducciones === false) {
    $queryError = true;
    $baseIngresosDeducciones = array('total_bs' => '0', 'total_divisa' => '0');
  }
  $basesPruebaDeducciones = array(
    'FACTURACION' => array('monto_bs' => 0, 'monto_usd' => 0),
    'ANTICIPO-50%' => array('monto_bs' => 0, 'monto_usd' => 0),
    'ANTICIPO-20%' => array('monto_bs' => 0, 'monto_usd' => 0)
  );
  if ($moduloId === 'ingresos') {
    foreach ($registros as $registroIngreso) {
      $tipoIngreso = strtoupper(trim((string) ($registroIngreso['tipo'] ?? '')));
      if (isset($basesPruebaDeducciones[$tipoIngreso])) {
        $basesPruebaDeducciones[$tipoIngreso]['monto_bs'] += (float) $registroIngreso['monto_bruto'];
        $basesPruebaDeducciones[$tipoIngreso]['monto_usd'] += (float) $registroIngreso['reconversion'];
      }
    }
  }
  foreach ($deduccionesIngresos as $deduccion) {
    $totalDeduccionesUSD += (float) $deduccion['monto_divisa'];
    $totalDeduccionesBs += (float) $deduccion['monto_deducciones_bs'];
  }
  $deduccionesDisponibles = is_array($opciones['deducciones'] ?? null) ? $opciones['deducciones'] : array();

  // Validación del indicador res_social_como_gasto
  $resSocialEsGasto = isset($obra['res_social_como_gasto']) && ($obra['res_social_como_gasto'] === 't' || $obra['res_social_como_gasto'] === true);

  if ($editingDeduccionId === '') {
    $tiposConfigurados = array();
    foreach ($deduccionesIngresos as $deduccionExistente) {
      $tiposConfigurados[(string) $deduccionExistente['tipo_deduccion_id']] = true;
    }

    $patenteRegistrada = false;
    if (is_array($deduccionesIngresos)){
      foreach ($deduccionesIngresos as $dReg){
        $nombreDReg = strtoupper($dReg['tipo_deduccion'] ?? '');
        $montoDReg = (float) ($dReg['monto_deducciones_bs'] ?? 0);
        if (strpos($nombreDReg, 'PATENTE')!= false && $montoDReg > 0) {
          $patenteRegistrada = true;
          break;
        }
      }
    }

    $deduccionesDisponibles = array_values(array_filter(
      $deduccionesDisponibles,
      function ($tipo) use ($tiposConfigurados, $resSocialEsGasto, $esObraPrivada, $patenteRegistrada, $anticiposRegistrados) {
        $nombreDedUpper = strtoupper($tipo['tipo_deduccion']);
        
        // Si ya está configurada, se oculta
        if (isset($tiposConfigurados[(string) $tipo['id']])) {
          return false;
        }

        if (strpos($nombreDedUpper, 'HT') !== false && ! $patenteRegistrada){
          return false;
        }
        
        // Si la responsabilidad social se maneja como gasto operativo, se oculta de las deducciones de ingreso
        if ($resSocialEsGasto && (strpos($nombreDedUpper, 'CRS') !== false || strpos($nombreDedUpper, 'RESPONSABILIDAD SOCIAL') !== false)) {
          return false;
        }

        // Validación de anticipos requeridos (se ocultan si no están cargados)
        if (strpos($nombreDedUpper, '50%') !== false && empty($anticiposRegistrados['ANTICIPO-50%'])) {
          return false;
        }
        if (strpos($nombreDedUpper, '20%') !== false && empty($anticiposRegistrados['ANTICIPO-20%'])) {
          return false;
        }

        return true;
      }
    ));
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
    .expense-reconciliation-table table { min-width: 1700px; }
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

        <?php if ($moduloId === 'gastos') { ?>
          <section class="obra-module-form" aria-labelledby="importar-gastos-titulo">
            <h4 id="importar-gastos-titulo">Conciliar gastos desde documentos</h4>
            <p class="text-muted">
              Carga el reporte PDF de gastos por obra y el libro de compras Excel. El cruce usa RIF, fecha e importes;
              una compra sin coincidencia queda pendiente de revisión y no se considera automáticamente no fiscal.
            </p>
            <form method="POST" enctype="multipart/form-data" action="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=gastos">
              <div class="form-group">
                <label for="reporte_obra">Reporte de gastos por obra (PDF, máximo 10 MB):</label>
                <input class="form-control" type="file" id="reporte_obra" name="reporte_obra" accept=".pdf,application/pdf" required>
              </div>
              <div class="form-group">
                <label for="libro_compras">Libro de compras (Excel .xlsx, máximo 10 MB):</label>
                <input class="form-control" type="file" id="libro_compras" name="libro_compras" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
              </div>
              <button type="submit" name="previsualizar_gastos" class="btn btn-outline-primary">Leer y cruzar documentos</button>
            </form>

            <?php if (is_array($gastoImportPreview) && count($gastoImportPreview['registros'] ?? array()) > 0) { ?>
              <h5 class="mt-4">Vista previa: <?php echo count($gastoImportPreview['registros']); ?> movimientos</h5>
              <p>
                Período analizado: <?php echo $escape(date('d/m/Y', strtotime($gastoImportPreview['reporte']['desde']))); ?>
                al <?php echo $escape(date('d/m/Y', strtotime($gastoImportPreview['reporte']['hasta']))); ?>.
                <?php if (!empty($gastoImportPreview['reporte']['obra'])) { ?>Rango de obra indicado en el PDF: <?php echo $escape($gastoImportPreview['reporte']['obra']); ?>.<?php } ?>
                Si coincide con el libro se propone el monto bruto de Excel; si no aparece, se usa el neto del PDF y se marca como no fiscal.
              </p>
              <p class="text-muted">
                “Recordar concepto y tipo” guarda el tipo que elijas asociado al texto del concepto.
                Cuando vuelva a aparecer ese mismo concepto, se propondrá ese tipo y podrás cambiarlo antes de confirmar.
              </p>
              <form method="POST" action="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=gastos">
                <input type="hidden" name="gasto_import_token" value="<?php echo $escape($gastoImportToken); ?>">
                <div class="obra-module-table expense-reconciliation-table">
                  <table class="table table-bordered table-striped">
                    <thead>
                      <tr>
                        <th>Incluir</th><th>Fecha</th><th>Proveedor / RIF</th><th>Concepto</th>
                        <th>Neto PDF (Bs.)</th><th>Cruce con libro</th><th>Monto a registrar (Bs.)</th>
                        <th>Tipo de gasto</th><th>Etapa</th><th>Fiscal</th><th>Recordar concepto y tipo</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($gastoImportPreview['registros'] as $indiceGasto => $gastoImportado) {
                        $seleccionGasto = isset($gastoImportRows[$indiceGasto]) && is_array($gastoImportRows[$indiceGasto])
                          ? $gastoImportRows[$indiceGasto]
                          : array();
                        $tipoSugerido = $seleccionGasto['tipo_gasto_id'] ?? ($gastoImportado['tipo_gasto_sugerido'] ?? '');
                        $fiscalSugerido = $seleccionGasto['fiscal'] ?? $gastoImportado['fiscal_sugerido'];
                        $estadoCruce = $gastoImportado['estado_libro'];
                        $etiquetaCruce = array(
                          'con_credito' => 'En libro · con derecho a crédito',
                          'sin_credito' => 'En libro · sin derecho a crédito',
                          'mixto' => 'En libro · mixto',
                          'ambiguo' => 'Coincidencia ambigua',
                          'sin_coincidencia' => 'Sin coincidencia'
                        )[$estadoCruce] ?? $estadoCruce;
                        $nombreCampoGasto = 'gasto_rows[' . (int) $indiceGasto . ']';
                        $montoBrutoGasto = $seleccionGasto['monto_bruto_bs'] ?? ($gastoImportado['monto_bruto_sugerido_bs'] !== null
                          ? number_format((float) $gastoImportado['monto_bruto_sugerido_bs'], 2, '.', '')
                          : '');
                      ?>
                        <tr>
                          <td><input type="checkbox" name="<?php echo $nombreCampoGasto; ?>[incluir]" value="1" <?php echo $haySeleccionGastoPublicada ? (isset($seleccionGasto['incluir']) && $seleccionGasto['incluir'] === '1' ? 'checked' : '') : 'checked'; ?> aria-label="Incluir gasto <?php echo (int) $indiceGasto + 1; ?>"></td>
                          <td><?php echo $escape(date('d/m/Y', strtotime($gastoImportado['fecha']))); ?></td>
                          <td><?php echo $escape($gastoImportado['proveedor']); ?><br><small><?php echo $escape($gastoImportado['rif_proveedor']); ?></small></td>
                          <td><?php echo $escape($gastoImportado['categoria_reporte'] . ($gastoImportado['descripcion'] !== '' ? ' · ' . $gastoImportado['descripcion'] : '')); ?></td>
                          <td><?php echo $escape($importe($gastoImportado['monto_neto_pdf_bs'])); ?></td>
                          <td>
                            <?php echo $escape($etiquetaCruce); ?>
                            <?php if ($gastoImportado['factura_libro'] !== null) { ?>
                              <br><small><?php echo $escape($gastoImportado['factura_libro']['numero_factura']); ?> · Bruto: Bs. <?php echo $escape($importe($gastoImportado['factura_libro']['monto_total_bs'])); ?> · Retención: Bs. <?php echo $escape($importe($gastoImportado['factura_libro']['retencion_iva_bs'])); ?></small>
                            <?php } elseif ($estadoCruce === 'ambiguo') { ?>
                              <?php foreach ($gastoImportado['candidatas_libro'] as $candidata) { ?>
                                <br><small><?php echo $escape($candidata['proveedor'] . ' · Factura ' . $candidata['numero_factura'] . ' · Bs. ' . $importe($candidata['monto_total_bs']) . ' · Retención Bs. ' . $importe($candidata['retencion_iva_bs'])); ?></small>
                              <?php } ?>
                            <?php } ?>
                          </td>
                          <td>
                            <input class="form-control" type="text" inputmode="decimal" name="<?php echo $nombreCampoGasto; ?>[monto_bruto_bs]" value="<?php echo $escape($montoBrutoGasto); ?>" aria-label="Monto a registrar">
                            <small><?php echo $escape($gastoImportado['origen_monto_bruto']); ?></small>
                          </td>
                          <td>
                            <select class="form-control" name="<?php echo $nombreCampoGasto; ?>[tipo_gasto_id]" aria-label="Tipo de gasto">
                              <option value="">Seleccione</option>
                              <?php foreach ($opciones['tipos'] as $tipoGasto) { ?>
                                <option value="<?php echo $escape($tipoGasto['id']); ?>" <?php echo (string) $tipoSugerido === (string) $tipoGasto['id'] ? 'selected' : ''; ?>><?php echo $escape($tipoGasto['nombre']); ?></option>
                              <?php } ?>
                            </select>
                          </td>
                          <td>
                            <select class="form-control" name="<?php echo $nombreCampoGasto; ?>[tipo_etapa_id]" aria-label="Etapa">
                              <option value="">Sin etapa</option>
                              <?php foreach ($opciones['etapas'] as $etapaGasto) { ?>
                                <option value="<?php echo $escape($etapaGasto['id']); ?>" <?php echo (string) ($seleccionGasto['tipo_etapa_id'] ?? '') === (string) $etapaGasto['id'] ? 'selected' : ''; ?>><?php echo $escape($etapaGasto['nombre']); ?></option>
                              <?php } ?>
                            </select>
                          </td>
                          <td>
                            <select class="form-control" name="<?php echo $nombreCampoGasto; ?>[fiscal]" aria-label="Confirmar condición fiscal">
                              <option value="1" <?php echo $fiscalSugerido === '1' ? 'selected' : ''; ?>>Sí</option>
                              <option value="0" <?php echo $fiscalSugerido === '0' ? 'selected' : ''; ?>>No</option>
                            </select>
                            <?php if ($gastoImportado['factura_libro'] === null) { ?><small>Sin coincidencia: No.</small><?php } else { ?><small>Coincide con el libro: Sí sugerido.</small><?php } ?>
                          </td>
                          <td>
                            <input class="form-control" type="text" maxlength="255" name="<?php echo $nombreCampoGasto; ?>[clave_regla]" value="<?php echo $escape($seleccionGasto['clave_regla'] ?? $gastoImportado['clave_regla']); ?>" aria-label="Concepto para recordar">
                            <label><input type="checkbox" name="<?php echo $nombreCampoGasto; ?>[guardar_regla]" value="1" <?php echo ($seleccionGasto['guardar_regla'] ?? '') === '1' ? 'checked' : ''; ?>> Recordar</label>
                          </td>
                        </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                </div>
                <button type="submit" name="confirmar_importacion_gastos" class="btn btn-primary">Confirmar e importar gastos seleccionados</button>
                <button type="submit" name="cancelar_importacion_gastos" class="btn btn-outline-secondary">Cancelar</button>
              </form>
            <?php } ?>
          </section>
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
                      <tr>
                        <th>
                          <input type="checkbox" id="seleccionar_todas" checked title="Marcar/Desmarcar todos" aria-label="Marcar o desmarcar todos">
                          Importar
                        </th>
                        <?php foreach ($camposVistaPrevia[$moduloId] as $campo => $etiqueta) { ?>
                          <th><?php echo $escape($etiqueta); ?></th>
                        <?php } ?>
                      </tr>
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
              <script>
                document.getElementById('seleccionar_todas').addEventListener('change', function () {
                  var checkboxes = document.querySelectorAll('input[name^="import_rows"][name$="[incluir]"]');
                  for (var i = 0; i < checkboxes.length; i++) {
                    checkboxes[i].checked = this.checked;
                  }
                });
              </script>
            <?php } ?>
          </section>
        <?php } ?>

        <?php if (in_array($moduloId, array('ingresos', 'gastos'), true) && !($moduloId === 'gastos' && $editingGastoId === '')) { ?>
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
                      } elseif ($field === 'estado_libro') {
                        $nombresCruce = array('con_credito' => 'En libro · con crédito', 'sin_credito' => 'En libro · sin crédito', 'mixto' => 'En libro · mixto', 'ambiguo' => 'Ambiguo', 'sin_coincidencia' => 'Sin coincidencia');
                        $valor = $nombresCruce[$valor] ?? $valor;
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
    <h4 id="deducciones-ingreso-titulo">Deducciones y Retenciones de Ingresos</h4>
    <p class="text-muted">
      Configura las retenciones y deducciones fiscales de la obra. Al elegir una deducción, la fórmula y el porcentaje predeterminado se cargarán automáticamente, pudiendo ajustarlo manualmente si la obra lo requiere.
    </p>

    <div class="alert alert-info" role="status">
      Base acumulada registrada: <strong><?php echo $escape($importe($baseIngresosDeducciones['total_bs'])); ?> Bs.</strong>
      (<?php echo $escape(number_format((float) $baseIngresosDeducciones['total_divisa'], 2, ',', '.')); ?> USD).
      <br>
      Total deducciones acumuladas: <strong><?php echo $escape($importe($totalDeduccionesBs)); ?> Bs.</strong>
      (<?php echo $escape(number_format($totalDeduccionesUSD, 2, ',', '.')); ?> USD).
    </div>

    <?php if (count($deduccionesDisponibles) === 0 && $deduccionEditar === null) { ?>
      <div class="alert alert-warning" role="status">
        Todas las deducciones activas para esta obra ya han sido configuradas o no hay tipos disponibles.
      </div>
    <?php } else { ?>
  <form class="obra-module-form" method="POST" action="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=ingresos">
  
<div class="form-group">
    <label for="fecha_deduccion">Fecha de la deducción / retención:</label>
    <input class="form-control" type="date" id="fecha_deduccion" name="fecha_deduccion" value="<?php echo $escape($_POST['fecha_deduccion'] ?? ($deduccionEditar['fecha_deduccion'] ?? '')); ?>" max="<?php echo date('Y-m-d'); ?>" required>
  </div>

  <div class="form-group">
    <label for="tipo_deduccion">Tipo de deducción / retención:</label>
    <select class="form-control" id="tipo_deduccion" name="tipo_deduccion" required>
      <option value="" disabled selected>Seleccione una deducción</option>
      <?php 
        $patenteRegistradaVisual = false;
        if(is_array($deduccionesIngresos)){
          foreach ($deduccionesIngresos AS $dReg){
            $nombreDReg = strtoupper($dReg['tipo_deduccion'] ?? '');
            $montoDReg = (float) ($dReg['monto_deducciones_bs'] ?? 0);
            if (strpos($nombreDReg, 'PATENTE') != false && $montoDReg > 0) {
              $patenteRegistradaVisual = true;
              break;
            }
          }
        }

        $listaDeduccionesMostrar = $deduccionEditar === null ? $deduccionesDisponibles : $opciones['deducciones'];
        foreach ($listaDeduccionesMostrar as $deduccion) { 
$nombreDedUpper = strtoupper($deduccion['tipo_deduccion']);
        $requiere50 = (strpos($nombreDedUpper, '50%') !== false && empty($anticiposRegistrados['ANTICIPO-50%']));
        $requiere20 = (strpos($nombreDedUpper, '20%') !== false && empty($anticiposRegistrados['ANTICIPO-20%']));
        $requierePatente = (strpos($nombreDedUpper, 'HT') !== false && !$patenteRegistradaVisual);
        $estaDeshabilitado = $requiere50 || $requiere20 || $requierePatente;
          
          $etiquetaExtra = '';
          if ($requiere50) $etiquetaExtra = ' (Requiere Anticipo 50% cargado)';
          if ($requiere20) $etiquetaExtra = ' (Requiere Anticipo 20% cargado)';
          if ($requierepatente) $etiquetaExtra = ' (Requiere Patente registrada previamente)';
      ?>
        <option value="<?php echo $escape($deduccion['id']); ?>" 
          <?php echo $estaDeshabilitado ? 'disabled' : ''; ?>>
          <?php echo $escape($deduccion['tipo_deduccion'] . $etiquetaExtra); ?>
        </option>
      <?php } ?>
    </select>
    <small id="deduccion_calculo_estado" class="form-text text-muted mt-1" role="status" aria-live="polite">
      Selecciona una opción para aplicar automáticamente su fórmula.
    </small>
  </div>

  <div class="form-group">
    <label for="porcentaje_deduccion">Porcentaje (%):</label>
    <input class="form-control" type="text" inputmode="decimal" id="porcentaje_deduccion" name="porcentaje" maxlength="8" placeholder="Ej. 2,0000" autocomplete="off">
  </div>

  <div class="form-group">
    <label for="divisa_deduccion">Divisa:</label>
    <input class="form-control" type="text" inputmode="decimal" id="divisa_deduccion" name="divisa" maxlength="8" placeholder="Ej. 200" autocomplete="off">
  </div>

  <div class="form-group">
    <label for="monto_deduccion_bs">Monto de deducción calculado (Bs.):</label>
    <input class="form-control" type="text" id="monto_deduccion_bs" data-total-bs="<?php echo $escape($baseIngresosDeducciones['total_bs']); ?>" value="0,00" readonly>
  </div>

  <div class="form-group">
    <label for="tasa_bcv_deduccion">Tasa BCV (Bs./USD):</label>
    <input class="form-control" type="text" id="tasa_bcv_deduccion" name="tasa_bcv" value="" readonly>
  </div>

  <div class="form-group">
    <label for="reconversion_deduccion">Reconversión (USD):</label>
    <input class="form-control" type="text" id="reconversion_deduccion" name="reconversion" value="" readonly>
    <small class="form-text text-muted">Calculado automáticamente según la tasa BCV de la fecha de la deducción.</small>
  </div>

  <button type="submit" name="guardar_deduccion" class="btn btn-warning text-white font-weight-bold">REGISTRAR DEDUCCIÓN</button>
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
    <th>Fecha</th>
    <th>Tipo de deducción</th>
    <th>Porcentaje/Divisa</th>
    <th>Deducción (Bs.)</th>
    <th>Tasa BCV</th>
    <th>Reconversión (USD)</th>
    <th>Acciones</th>
  </tr>
</thead>
<tbody>
  <?php foreach ($deduccionesIngresos as $deduccion) { ?>
    <tr>
      <td><?php echo $escape(date('d/m/Y', strtotime($deduccion['fecha_deduccion'] ?? 'now'))); ?></td>
      <td><?php echo $escape($deduccion['tipo_deduccion']); ?></td>
      <td><?php echo $escape($deduccion['porcentaje'] === null ? '—' : number_format((float) $deduccion['porcentaje'], 4, ',', '.') . '%'); ?></td>
      <td><?php echo $escape(number_format((float) $deduccion['monto_deducciones_bs'], 2, ',', '.')); ?></td>
      <td><?php echo $escape(number_format((float) ($deduccion['tasa_bcv'] ?? 0), 4, ',', '.')); ?></td>
      <td><?php echo $escape(number_format((float) ($deduccion['reconversion'] ?? 0), 8, ',', '.')); ?></td>
      <td>
        <a href="obra_modulo_admin.php?obraId=<?php echo rawurlencode($obraId); ?>&modulo=ingresos&editarDeduccion=<?php echo rawurlencode($deduccion['id']); ?>" style="color: green" title="Editar deducción">
          <i class="fas fa-edit" aria-hidden="true"></i>
        </a>
      </td>
    </tr>
  <?php } ?>
</tbody>
        </table>
      </div>
    <?php } ?>
  </section>
<?php } ?>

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
    <script></script>
  <?php }
  } ?>
</body>
</html>