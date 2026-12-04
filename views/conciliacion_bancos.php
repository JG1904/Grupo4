<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../bd/bancos_conciliacion.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/conciliacion_bancos.php');
    exit;
}

$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$semestresUrl = $esAdministrador ? 'acm_semestres.php' : '../views_usuario/acm_semestres.php';
$concretoUrl = $esAdministrador ? 'acm_dashboard.php' : '../views_usuario/acm_dashboard.php';
$agregadosUrl = $esAdministrador ? 'agregados_dashboard.php' : '../views_usuario/agregados_dashboard.php';
$asfaltoUrl = $esAdministrador ? 'asfalto_dashboard.php' : '../views_usuario/asfalto_dashboard.php';
$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';
$logoutUrl = $esAdministrador ? 'logout.php' : 'logout_usuario.php';

function conciliacion_esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function conciliacion_bs($value)
{
    return 'Bs. ' . number_format((float) $value, 2, ',', '.');
}

function conciliacion_fecha($value)
{
    $fecha = DateTime::createFromFormat('!Y-m-d', (string) $value);

    return $fecha instanceof DateTime ? $fecha->format('d/m/Y') : (string) $value;
}

function conciliacion_estado_nombre($estado)
{
    $nombres = array(
        'coincide' => 'Coincide',
        'coincide_agrupado' => 'Coincide agrupado',
        'revisar_referencia' => 'Monto y fecha coinciden; revisar referencia',
        'revisar_monto' => 'Coincidencia con diferencia de monto',
        'coincide_revision_usuario' => 'Coincide (revisión del usuario)',
        'solo_estado' => 'Solo en el estado de cuenta',
        'solo_libro' => 'Solo en BANCOS MAYO',
        'fuera_rango_visible' => 'Fuera del rango de movimientos visibles',
        'sin_egreso' => 'Sin egreso coincidente',
        'egreso_ambiguo' => 'Egreso ambiguo; revisar',
    );

    return isset($nombres[$estado]) ? $nombres[$estado] : (string) $estado;
}

$configuraciones = bancos_conciliacion_configuracion();
$bancoSeleccionado = isset($_GET['banco']) && is_string($_GET['banco']) ? $_GET['banco'] : 'todos';
$estadoSeleccionado = isset($_GET['estado']) && is_string($_GET['estado']) ? $_GET['estado'] : 'todos';
$estadosPermitidos = array('todos', 'coincide', 'coincide_revision_usuario', 'coincide_agrupado', 'revisar_referencia', 'revisar_monto', 'solo_estado', 'solo_libro', 'fuera_rango_visible', 'sin_egreso', 'egreso_ambiguo');
if ($bancoSeleccionado !== 'todos' && !isset($configuraciones[$bancoSeleccionado])) {
    $bancoSeleccionado = 'todos';
}
if (!in_array($estadoSeleccionado, $estadosPermitidos, true)) {
    $estadoSeleccionado = 'todos';
}

$errorConciliacion = '';
$resumenes = array();
$movimientos = array();
$totalLibro = 0.0;
$totalEstados = 0.0;
$totalCoincidente = 0;
$totalRevisionReferencia = 0;
$totalRevisionMonto = 0;
$totalPendiente = 0;
$totalFueraCobertura = 0;
$basePrivada = __DIR__ . '/../storage/private/bancos_mayo_2026';

try {
    $registrosLibroPorBanco = array();
    $estadosLeidos = array();
    $egresosOtrosBancos = array();
    foreach ($configuraciones as $claveBanco => $configuracion) {
        $rutaLibro = $basePrivada . DIRECTORY_SEPARATOR . $configuracion['libro'];
        $registrosLibro = bancos_conciliacion_cargar_libro($rutaLibro, $configuracion);
        if ($claveBanco === 'banesco') {
            $registrosLibro = array_values(array_filter($registrosLibro, function ($registro) {
                return $registro['fecha'] >= '2026-05-11';
            }));
        }
        $registrosLibroPorBanco[$claveBanco] = $registrosLibro;
        if ($configuracion['formato'] === 'sin_estado') {
            continue;
        }

        $rutaEstado = $basePrivada . DIRECTORY_SEPARATOR . $configuracion['estado'];
        $estadoLeido = bancos_conciliacion_cargar_estado($rutaEstado, $claveBanco, $configuracion);
        $estadosLeidos[$claveBanco] = $estadoLeido;
        foreach ($estadoLeido['movimientos'] as $movimiento) {
            if ($movimiento['debito'] <= 0 || ($claveBanco === 'banesco' && $movimiento['fecha'] < '2026-05-11')) {
                continue;
            }
            $egresosOtrosBancos[] = array(
                'fecha' => $movimiento['fecha'],
                'monto' => $movimiento['debito'],
                'banco' => $configuracion['nombre'],
                'referencia' => $movimiento['referencia'],
                'descripcion' => $movimiento['descripcion'],
            );
        }
    }

    $confirmacionesUsuario100x100 = array(
        '100x100_tarjeta:2' => array(
            'fecha' => '2026-05-19',
            'monto' => 50000.00,
            'tipo' => 'FONDOS PROPIOS',
            'motivo' => 'Fondos propios transferidos entre cuentas de 100% Banco, confirmado por revisión del usuario.',
        ),
    );
    $confirmacionesUsuarioAplicadas = array();
    $ingresos100x100 = array();
    foreach (array('100x100_tarjeta', '100x100_transferencia') as $claveCuenta100x100) {
        foreach ($registrosLibroPorBanco[$claveCuenta100x100] as $registro) {
            $idIngreso = $claveCuenta100x100 . ':' . $registro['fila'];
            if (isset($confirmacionesUsuario100x100[$idIngreso])) {
                $confirmacion = $confirmacionesUsuario100x100[$idIngreso];
                if ($registro['fecha'] !== $confirmacion['fecha']
                    || (int) round($registro['monto'] * 100) !== (int) round($confirmacion['monto'] * 100)
                    || strtoupper(trim($registro['tipo'])) !== $confirmacion['tipo']) {
                    throw new RuntimeException('La confirmación del usuario ya no coincide con el movimiento de 100% Banco esperado.');
                }
                $confirmacionesUsuarioAplicadas[$idIngreso] = $confirmacion;
                continue;
            }
            $ingresos100x100[] = array(
                'id' => $idIngreso,
                'cuenta' => $claveCuenta100x100,
                'registro' => $registro,
                'fecha' => $registro['fecha'],
                'monto' => $registro['monto'],
            );
        }
    }
    if (count($confirmacionesUsuarioAplicadas) !== count($confirmacionesUsuario100x100)) {
        throw new RuntimeException('No se encontró el movimiento de 100% Banco confirmado por el usuario.');
    }
    $validacionEgresos100x100 = bancos_conciliacion_cruzar_egresos($ingresos100x100, $egresosOtrosBancos, 3);

    foreach ($configuraciones as $claveBanco => $configuracion) {
        $registrosLibro = $registrosLibroPorBanco[$claveBanco];
        if ($configuracion['formato'] === 'sin_estado') {
            $filasBanco = array();
            $egresosCoincidentes = array();
            foreach ($registrosLibro as $registro) {
                $idIngreso = $claveBanco . ':' . $registro['fila'];
                $confirmacionUsuario = isset($confirmacionesUsuario100x100[$idIngreso])
                    ? $confirmacionesUsuario100x100[$idIngreso]
                    : null;
                $egreso = isset($validacionEgresos100x100['coincidencias'][$idIngreso])
                    ? $validacionEgresos100x100['coincidencias'][$idIngreso]
                    : null;
                $egresosAmbiguos = isset($validacionEgresos100x100['ambiguos'][$idIngreso])
                    ? $validacionEgresos100x100['ambiguos'][$idIngreso]
                    : array();

                if ($confirmacionUsuario !== null) {
                    $estadoFila = 'coincide_revision_usuario';
                    $egresosCoincidentes[] = array('monto' => $registro['monto']);
                    $descripcionEstado = $confirmacionUsuario['motivo'];
                    $referenciaEstado = 'Revisión del usuario';
                    $montoEstado = $registro['monto'];
                } elseif ($egreso !== null) {
                    $estadoFila = 'coincide';
                    $egresosCoincidentes[] = $egreso;
                    $descripcionEstado = 'Egreso el ' . conciliacion_fecha($egreso['fecha'])
                        . ' en ' . $egreso['banco'] . ': ' . $egreso['descripcion'];
                    $referenciaEstado = $egreso['referencia'];
                    $montoEstado = $egreso['monto'];
                } elseif (count($egresosAmbiguos) > 0) {
                    $estadoFila = 'egreso_ambiguo';
                    $opciones = array();
                    foreach (array_slice($egresosAmbiguos, 0, 3) as $posibleEgreso) {
                        $opciones[] = $posibleEgreso['banco'] . ' ' . conciliacion_fecha($posibleEgreso['fecha'])
                            . ' (ref. ' . $posibleEgreso['referencia'] . ')';
                    }
                    $descripcionEstado = 'Posibles egresos: ' . implode('; ', $opciones);
                    $referenciaEstado = '';
                    $montoEstado = null;
                } else {
                    $estadoFila = 'sin_egreso';
                    $descripcionEstado = 'No se encontró un débito exacto dentro del rango de fechas permitido.';
                    $referenciaEstado = '';
                    $montoEstado = null;
                }

                $filasBanco[] = array(
                    'fecha' => $registro['fecha'],
                    'referencia_libro' => $registro['referencia'],
                    'referencia_estado' => $referenciaEstado,
                    'descripcion_libro' => $registro['descripcion'],
                    'descripcion_estado' => $descripcionEstado,
                    'tipo' => $registro['tipo'],
                    'cliente' => $registro['cliente'],
                    'monto_libro' => $registro['monto'],
                    'monto_estado' => $montoEstado,
                    'estado' => $estadoFila,
                    'fila_libro' => $registro['fila'],
                    'referencia_revision' => false,
                    'diferencia_monto' => false,
                );
            }
            usort($filasBanco, function ($izquierda, $derecha) {
                return strcmp($izquierda['fecha'], $derecha['fecha']);
            });
            $fechasLibro = array_column($registrosLibro, 'fecha');
            $sumaLibro = round(array_sum(array_column($registrosLibro, 'monto')), 2);
            $sumaEstado = round(array_sum(array_column($egresosCoincidentes, 'monto')), 2);
            $conteos = array_count_values(array_column($filasBanco, 'estado'));
            $resumenes[$claveBanco] = array(
                'nombre' => $configuracion['nombre'],
                'desde' => count($fechasLibro) > 0 ? min($fechasLibro) : '',
                'hasta' => count($fechasLibro) > 0 ? max($fechasLibro) : '',
                'movimientos_libro' => count($registrosLibro),
                'creditos_estado' => count($egresosCoincidentes),
                'total_libro' => $sumaLibro,
                'total_estado' => $sumaEstado,
                'diferencia' => round($sumaLibro - $sumaEstado, 2),
                'coincidentes' => (int) (isset($conteos['coincide']) ? $conteos['coincide'] : 0)
                    + (int) (isset($conteos['coincide_revision_usuario']) ? $conteos['coincide_revision_usuario'] : 0),
                'referencias_revision' => 0,
                'montos_revision' => 0,
                'pendientes' => (int) (isset($conteos['sin_egreso']) ? $conteos['sin_egreso'] : 0)
                    + (int) (isset($conteos['egreso_ambiguo']) ? $conteos['egreso_ambiguo'] : 0),
                'fuera_rango_visible' => 0,
                'total_fuera_rango_visible' => 0.0,
                'movimientos' => $filasBanco,
            );
        } else {
            $estadoLeido = $estadosLeidos[$claveBanco];
            $creditos = array_values(array_filter($estadoLeido['movimientos'], function ($movimiento) {
                return $movimiento['credito'] > 0;
            }));
            $registrosCubiertos = array_values(array_filter($registrosLibro, function ($registro) use ($estadoLeido) {
                return $registro['fecha'] >= $estadoLeido['desde'] && $registro['fecha'] <= $estadoLeido['hasta'];
            }));
            $registrosFueraCobertura = array_values(array_filter($registrosLibro, function ($registro) use ($estadoLeido) {
                return $registro['fecha'] < $estadoLeido['desde'] || $registro['fecha'] > $estadoLeido['hasta'];
            }));
            $filasBanco = bancos_conciliacion_reconciliar($registrosCubiertos, $estadoLeido['movimientos']);
            foreach ($registrosFueraCobertura as $registro) {
                $filasBanco[] = array(
                    'fecha' => $registro['fecha'],
                    'referencia_libro' => $registro['referencia'],
                    'referencia_estado' => '',
                    'descripcion_libro' => $registro['descripcion'],
                    'descripcion_estado' => '',
                    'tipo' => $registro['tipo'],
                    'cliente' => $registro['cliente'],
                    'monto_libro' => $registro['monto'],
                    'monto_estado' => null,
                    'estado' => 'fuera_rango_visible',
                    'fila_libro' => $registro['fila'],
                    'referencia_revision' => false,
                    'diferencia_monto' => false,
                );
            }
            usort($filasBanco, function ($izquierda, $derecha) {
                $fecha = strcmp($izquierda['fecha'], $derecha['fecha']);
                return $fecha !== 0 ? $fecha : strcmp($izquierda['estado'], $derecha['estado']);
            });
            $sumaLibro = array_sum(array_column($registrosCubiertos, 'monto'));
            $sumaEstado = array_sum(array_column($creditos, 'credito'));
            $conteos = array_count_values(array_column($filasBanco, 'estado'));
            $revisionesReferencia = count(array_filter($filasBanco, function ($fila) {
                return !empty($fila['referencia_revision']);
            }));

            $resumenes[$claveBanco] = array(
                'nombre' => $configuracion['nombre'],
                'desde' => $estadoLeido['desde'],
                'hasta' => $estadoLeido['hasta'],
                'movimientos_libro' => count($registrosCubiertos),
                'creditos_estado' => count($creditos),
                'total_libro' => round($sumaLibro, 2),
                'total_estado' => round($sumaEstado, 2),
                'diferencia' => round($sumaLibro - $sumaEstado, 2),
                'coincidentes' => (int) (isset($conteos['coincide']) ? $conteos['coincide'] : 0)
                    + (int) (isset($conteos['coincide_agrupado']) ? $conteos['coincide_agrupado'] : 0)
                    + (int) (isset($conteos['revisar_referencia']) ? $conteos['revisar_referencia'] : 0)
                    + (int) (isset($conteos['revisar_monto']) ? $conteos['revisar_monto'] : 0),
                'referencias_revision' => $revisionesReferencia,
                'montos_revision' => (int) (isset($conteos['revisar_monto']) ? $conteos['revisar_monto'] : 0),
                'pendientes' => (int) (isset($conteos['solo_estado']) ? $conteos['solo_estado'] : 0)
                    + (int) (isset($conteos['solo_libro']) ? $conteos['solo_libro'] : 0),
                'fuera_rango_visible' => count($registrosFueraCobertura),
                'total_fuera_rango_visible' => round(array_sum(array_column($registrosFueraCobertura, 'monto')), 2),
                'movimientos' => $filasBanco,
            );

            if ($bancoSeleccionado === 'todos' || $bancoSeleccionado === $claveBanco) {
                foreach ($filasBanco as $fila) {
                    if ($estadoSeleccionado === 'todos' || $estadoSeleccionado === $fila['estado']) {
                        $fila['banco'] = $configuracion['nombre'];
                        $movimientos[] = $fila;
                    }
                }
                $totalLibro += $sumaLibro;
                $totalEstados += $sumaEstado;
                $totalCoincidente += $resumenes[$claveBanco]['coincidentes'];
                $totalRevisionReferencia += $resumenes[$claveBanco]['referencias_revision'];
                $totalRevisionMonto += $resumenes[$claveBanco]['montos_revision'];
                $totalPendiente += $resumenes[$claveBanco]['pendientes'];
                $totalFueraCobertura += $resumenes[$claveBanco]['fuera_rango_visible'];
            }
        }

        if ($configuracion['formato'] === 'sin_estado' && ($bancoSeleccionado === 'todos' || $bancoSeleccionado === $claveBanco)) {
            foreach ($resumenes[$claveBanco]['movimientos'] as $fila) {
                if ($estadoSeleccionado === 'todos' || $estadoSeleccionado === $fila['estado']) {
                    $fila['banco'] = $configuracion['nombre'];
                    $movimientos[] = $fila;
                }
            }
            $totalLibro += $resumenes[$claveBanco]['total_libro'];
            $totalEstados += $resumenes[$claveBanco]['total_estado'];
            $totalCoincidente += $resumenes[$claveBanco]['coincidentes'];
            $totalPendiente += $resumenes[$claveBanco]['pendientes'];
        }
    }
} catch (Throwable $e) {
    $errorConciliacion = $e->getMessage();
}

$diferenciaTotal = round($totalLibro - $totalEstados, 2);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Conciliación de ingresos | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <style>
    :root { --bank-primary:#36566f; --bank-border:#e2e8f0; --bank-bg:#f4f6f8; }
    body { background:var(--bank-bg); }
    .bank-page { padding-top:24px; padding-bottom:30px; }
    .bank-hero { margin-bottom:22px; padding:30px; border-radius:12px; color:#fff; background:linear-gradient(135deg,#36566f,#243746); box-shadow:0 10px 25px rgba(36,55,70,.18); }
    .bank-hero h1 { margin:5px 0 7px; color:#fff; font-size:26px; font-weight:800; }
    .bank-hero p { max-width:900px; margin:0; opacity:.94; }
    .bank-nav { display:flex; flex-wrap:wrap; gap:7px; }
    .bank-nav .portal-nav-link.active { background:var(--bank-primary); }
    .bank-filters,.bank-kpi,.bank-panel { border:1px solid var(--bank-border); border-radius:10px; background:#fff; box-shadow:0 4px 16px rgba(0,0,0,.04); }
    .bank-filters { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)) auto; align-items:end; gap:14px; margin-bottom:18px; padding:18px; }
    .bank-filters label { display:block; margin-bottom:5px; color:#475569; font-size:12px; font-weight:700; }
    .bank-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:18px; }
    .bank-kpi { min-width:0; padding:15px 16px; }
    .bank-kpi-label { margin-bottom:5px; color:#64748b; font-size:10px; font-weight:700; letter-spacing:.4px; text-transform:uppercase; }
    .bank-kpi-value { color:#1e293b; font-size:19px; font-weight:800; overflow-wrap:anywhere; }
    .bank-panel { margin-bottom:18px; padding:18px; }
    .bank-panel h2 { margin:0 0 13px; color:#1e293b; font-size:17px; font-weight:800; }
    .bank-table-wrap { overflow-x:auto; }
    .bank-table { margin-bottom:0; font-size:12px; }
    .bank-table th { color:#475569; font-size:10px; text-transform:uppercase; white-space:nowrap; }
    .bank-table td,.bank-table th { vertical-align:middle; }
    .bank-detail { min-width:220px; max-width:440px; overflow-wrap:anywhere; }
    .bank-detail small { display:block; margin-top:3px; color:#64748b; }
    .bank-status { display:inline-block; padding:4px 7px; border-radius:12px; font-size:10px; font-weight:700; white-space:normal; }
    .bank-status--matched { background:#dcfce7; color:#166534; }
    .bank-status--review { background:#fef3c7; color:#92400e; }
    .bank-status--missing { background:#fee2e2; color:#991b1b; }
    .bank-note { margin:0 0 18px; padding:13px 15px; border-left:4px solid #E69F00; border-radius:6px; background:#fff8e6; color:#5f4b1b; font-size:13px; }
    .bank-empty { padding:28px 16px; color:#64748b; text-align:center; }
    .bank-footer { padding:16px 0; color:#64748b; font-size:12px; }
    @media (max-width:1199.98px) { .bank-kpis { grid-template-columns:repeat(3,minmax(0,1fr)); } }
    @media (max-width:767.98px) { .bank-filters { grid-template-columns:1fr 1fr; } .bank-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:575.98px) { .bank-hero { padding:22px; } .bank-hero h1 { font-size:22px; } .bank-filters,.bank-kpis { grid-template-columns:1fr; } }
  </style>
</head>
<body>
<header class="concrete-header">
  <div class="container concrete-header-inner">
    <a class="concrete-brand" href="<?php echo conciliacion_esc($portalUrl); ?>">
      <img src="../images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
      <span><strong>Espacio Empresarial ACM</strong><small>Conciliación de ingresos</small></span>
    </a>
    <nav class="bank-nav" aria-label="Navegación ACM">
      <a class="portal-nav-link" href="<?php echo conciliacion_esc($portalUrl); ?>"><i class="fas fa-th-large" aria-hidden="true"></i> Portal ACM</a>
      <a class="portal-nav-link" href="<?php echo conciliacion_esc($semestresUrl); ?>"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Períodos ACM</a>
      <a class="portal-nav-link" href="<?php echo conciliacion_esc($concretoUrl); ?>"><i class="fas fa-cube" aria-hidden="true"></i> Concreto</a>
      <a class="portal-nav-link" href="<?php echo conciliacion_esc($agregadosUrl); ?>"><i class="fas fa-layer-group" aria-hidden="true"></i> Agregados</a>
      <a class="portal-nav-link" href="<?php echo conciliacion_esc($asfaltoUrl); ?>"><i class="fas fa-road" aria-hidden="true"></i> Asfalto</a>
      <a class="btn-return-group4" href="<?php echo conciliacion_esc($inicioUrl); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Grupo 4</a>
      <a class="portal-nav-link text-danger" href="<?php echo conciliacion_esc($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Salir</a>
    </nav>
  </div>
</header>

<main class="container concrete-page bank-page">
  <section class="bank-hero">
    <span class="badge badge-light">ACM · Mayo 2026</span>
    <h1>Conciliación de ingresos bancarios</h1>
    <p>Compara los créditos de Banesco, Bancamiga, Banplus, Plaza y Venezuela con “BANCOS MAYO 2026” y valida los ingresos de 100% Banco contra egresos de los otros estados.</p>
  </section>

  <?php if ($errorConciliacion !== ''): ?>
  <div class="alert alert-danger" role="alert"><strong>No se pudo completar la conciliación.</strong><div><?php echo conciliacion_esc($errorConciliacion); ?></div></div>
  <?php else: ?>
  <p class="bank-note"><strong>Criterio:</strong> se comparan créditos por banco, fecha y monto en bolívares (tolerancia máxima de Bs. 0,01). También se permiten importes agrupados cuando varias partidas del libro suman un crédito bancario. Para 100% Banco, se busca un débito exacto en otro estado, priorizando el mismo día y aceptando hasta tres días naturales solo si el cruce es único; los casos ambiguos o sin soporte quedan pendientes. Los débitos se usan únicamente para verificar 100% Banco, no se cuentan como ingresos. Los movimientos del libro fuera del rango visible del PDF se muestran como no verificables.</p>
  <?php if ($bancoSeleccionado === 'todos' || $bancoSeleccionado === 'banesco'): ?>
  <p class="bank-note"><strong>Alcance de Banesco:</strong> se excluyen de la conciliación y de la búsqueda de egresos de soporte los movimientos anteriores al 11/05, primera fecha con movimientos visibles en el estado de cuenta.</p>
  <?php endif; ?>

  <form class="bank-filters" method="get" action="conciliacion_bancos.php">
    <div>
      <label for="filtro-banco">Banco</label>
      <select class="form-control" id="filtro-banco" name="banco">
        <option value="todos"<?php echo $bancoSeleccionado === 'todos' ? ' selected' : ''; ?>>Todos</option>
        <?php foreach ($configuraciones as $clave => $configuracion): ?>
        <option value="<?php echo conciliacion_esc($clave); ?>"<?php echo $bancoSeleccionado === $clave ? ' selected' : ''; ?>><?php echo conciliacion_esc($configuracion['nombre']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="filtro-estado">Estado de conciliación</label>
      <select class="form-control" id="filtro-estado" name="estado">
        <option value="todos"<?php echo $estadoSeleccionado === 'todos' ? ' selected' : ''; ?>>Todos</option>
        <option value="coincide"<?php echo $estadoSeleccionado === 'coincide' ? ' selected' : ''; ?>>Coincide</option>
        <option value="coincide_revision_usuario"<?php echo $estadoSeleccionado === 'coincide_revision_usuario' ? ' selected' : ''; ?>>Coincide (revisión del usuario)</option>
        <option value="coincide_agrupado"<?php echo $estadoSeleccionado === 'coincide_agrupado' ? ' selected' : ''; ?>>Coincide agrupado</option>
        <option value="revisar_referencia"<?php echo $estadoSeleccionado === 'revisar_referencia' ? ' selected' : ''; ?>>Revisar referencia</option>
        <option value="revisar_monto"<?php echo $estadoSeleccionado === 'revisar_monto' ? ' selected' : ''; ?>>Revisar diferencia de monto</option>
        <option value="solo_estado"<?php echo $estadoSeleccionado === 'solo_estado' ? ' selected' : ''; ?>>Solo en estado de cuenta</option>
        <option value="solo_libro"<?php echo $estadoSeleccionado === 'solo_libro' ? ' selected' : ''; ?>>Solo en BANCOS MAYO</option>
        <option value="fuera_rango_visible"<?php echo $estadoSeleccionado === 'fuera_rango_visible' ? ' selected' : ''; ?>>Fuera del rango de movimientos visibles</option>
        <option value="sin_egreso"<?php echo $estadoSeleccionado === 'sin_egreso' ? ' selected' : ''; ?>>Sin egreso coincidente</option>
        <option value="egreso_ambiguo"<?php echo $estadoSeleccionado === 'egreso_ambiguo' ? ' selected' : ''; ?>>Egreso ambiguo; revisar</option>
      </select>
    </div>
    <button class="btn btn-primary" type="submit"><i class="fas fa-filter" aria-hidden="true"></i> Filtrar</button>
  </form>

  <section class="bank-kpis" aria-label="Resumen de conciliación">
    <article class="bank-kpi"><div class="bank-kpi-label">Total registrado en el libro</div><div class="bank-kpi-value"><?php echo conciliacion_bs($totalLibro); ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Créditos y egresos de soporte</div><div class="bank-kpi-value"><?php echo conciliacion_bs($totalEstados); ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Diferencia neta</div><div class="bank-kpi-value"><?php echo conciliacion_bs($diferenciaTotal); ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Importes y fechas conciliados</div><div class="bank-kpi-value"><?php echo (int) $totalCoincidente; ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Diferencias de monto / referencias</div><div class="bank-kpi-value"><?php echo (int) $totalRevisionMonto; ?> / <?php echo (int) $totalRevisionReferencia; ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Pendientes dentro del período</div><div class="bank-kpi-value"><?php echo (int) $totalPendiente; ?></div></article>
    <article class="bank-kpi"><div class="bank-kpi-label">Sin contraparte en rango visible</div><div class="bank-kpi-value"><?php echo (int) $totalFueraCobertura; ?></div></article>
  </section>

  <section class="bank-panel" aria-labelledby="bank-summary-title">
    <h2 id="bank-summary-title">Resumen por banco</h2>
    <div class="bank-table-wrap">
      <table class="table table-bordered bank-table">
        <caption class="sr-only">Totales de ingresos registrados y créditos o egresos de soporte en estados de cuenta.</caption>
        <thead><tr><th scope="col">Banco</th><th scope="col">Fechas con movimientos visibles</th><th scope="col">Ingresos del libro</th><th scope="col">Créditos / egresos comprobados</th><th scope="col">Diferencia</th><th scope="col">Conciliados</th><th scope="col">Montos por revisar</th><th scope="col">Referencias por revisar</th><th scope="col">Pendientes</th><th scope="col">Sin contraparte en rango visible</th></tr></thead>
        <tbody>
          <?php foreach ($resumenes as $clave => $resumen): ?>
          <?php if ($bancoSeleccionado !== 'todos' && $bancoSeleccionado !== $clave) { continue; } ?>
          <tr>
            <th scope="row"><?php echo conciliacion_esc($resumen['nombre']); ?></th>
            <td><?php echo conciliacion_esc(conciliacion_fecha($resumen['desde'])); ?>–<?php echo conciliacion_esc(conciliacion_fecha($resumen['hasta'])); ?></td>
            <td><?php echo conciliacion_bs($resumen['total_libro']); ?> <small>(<?php echo (int) $resumen['movimientos_libro']; ?>)</small></td>
            <td><?php echo conciliacion_bs($resumen['total_estado']); ?> <small>(<?php echo (int) $resumen['creditos_estado']; ?>)</small></td>
            <td><?php echo conciliacion_bs($resumen['diferencia']); ?></td>
            <td><?php echo (int) $resumen['coincidentes']; ?></td>
            <td><?php echo (int) $resumen['montos_revision']; ?></td>
            <td><?php echo (int) $resumen['referencias_revision']; ?></td>
            <td><?php echo (int) $resumen['pendientes']; ?></td>
            <td><?php echo (int) $resumen['fuera_rango_visible']; ?> <small>(<?php echo conciliacion_bs($resumen['total_fuera_rango_visible']); ?>)</small></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="bank-panel" aria-labelledby="bank-detail-title">
    <h2 id="bank-detail-title">Detalle de movimientos · <?php echo count($movimientos); ?></h2>
    <?php if (count($movimientos) === 0): ?>
    <div class="bank-empty">No hay movimientos para los filtros seleccionados.</div>
    <?php else: ?>
    <div class="bank-table-wrap">
      <table class="table table-bordered bank-table">
        <caption class="sr-only">Detalle de conciliación de ingresos según fecha y monto.</caption>
        <thead><tr><th scope="col">Banco</th><th scope="col">Estado</th><th scope="col">Fecha</th><th scope="col">Ingreso en el libro</th><th scope="col">Crédito / egreso de soporte</th><th scope="col">Detalle del libro / estado de cuenta</th><th scope="col">Referencia y fila del libro</th></tr></thead>
        <tbody>
          <?php foreach ($movimientos as $movimiento): ?>
          <?php
            $claseEstado = in_array($movimiento['estado'], array('coincide', 'coincide_revision_usuario', 'coincide_agrupado'), true)
                ? 'matched'
                : (in_array($movimiento['estado'], array('solo_estado', 'solo_libro', 'sin_egreso'), true) ? 'missing' : 'review');
          ?>
          <tr>
            <td><?php echo conciliacion_esc($movimiento['banco']); ?></td>
            <td><span class="bank-status bank-status--<?php echo conciliacion_esc($claseEstado); ?>"><?php echo conciliacion_esc(conciliacion_estado_nombre($movimiento['estado'])); ?></span></td>
            <td><?php echo conciliacion_esc(conciliacion_fecha($movimiento['fecha'])); ?></td>
            <td><?php echo $movimiento['monto_libro'] === null ? '&mdash;' : conciliacion_bs($movimiento['monto_libro']); ?></td>
            <td><?php echo $movimiento['monto_estado'] === null ? '&mdash;' : conciliacion_bs($movimiento['monto_estado']); ?></td>
            <td class="bank-detail">
              <?php if ($movimiento['descripcion_libro'] !== ''): ?><strong><?php echo conciliacion_esc($movimiento['tipo'] !== '' ? $movimiento['tipo'] : 'Registro del libro'); ?></strong><?php if ($movimiento['cliente'] !== ''): ?> · <?php echo conciliacion_esc($movimiento['cliente']); ?><?php endif; ?><small><?php echo conciliacion_esc($movimiento['descripcion_libro']); ?></small><?php endif; ?>
              <?php if ($movimiento['descripcion_estado'] !== ''): ?><small><?php echo conciliacion_esc($movimiento['descripcion_estado']); ?></small><?php endif; ?>
            </td>
            <td class="bank-detail">
              <?php if ($movimiento['referencia_libro'] !== ''): ?>Libro: <?php echo conciliacion_esc($movimiento['referencia_libro']); ?><?php endif; ?>
              <?php if ($movimiento['referencia_estado'] !== ''): ?><small>Estado: <?php echo conciliacion_esc($movimiento['referencia_estado']); ?></small><?php endif; ?>
              <?php if ($movimiento['fila_libro'] !== null && $movimiento['fila_libro'] !== ''): ?><small>Fila(s) del libro: <?php echo conciliacion_esc($movimiento['fila_libro']); ?></small><?php endif; ?>
              <?php if ($movimiento['referencia_libro'] === '' && $movimiento['referencia_estado'] === ''): ?>&mdash;<?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</main>

<footer class="bank-footer"><div class="container"><p class="mb-0">&copy; <?php echo date('Y'); ?> <strong>Asfaltos-Concretos Manto 2016, C.A.</strong> · Conciliación de ingresos según documentos de mayo de 2026.</p></div></footer>
</body>
</html>
