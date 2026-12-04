<?php
require_once __DIR__ . '/../bd/sesion.php';
require_once __DIR__ . '/../bd/ingresos_bancarios_categorias.php';

$sesion = new sesion();
$sesion->sesion();
$usuario = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$esAdministrador = isset($usuario['rol_id']) && (int) $usuario['rol_id'] === 1;
$scriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
if (!$esAdministrador && strpos($scriptName, '/views_usuario/') === false) {
    header('Location: ../views_usuario/ingresos_bancarios_categorias.php');
    exit;
}

$portalUrl = $esAdministrador ? 'acm_portal.php' : '../views_usuario/acm_portal.php';
$semestresUrl = $esAdministrador ? 'acm_semestres.php' : '../views_usuario/acm_semestres.php';

function ingresos_bancarios_categorias_esc($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function ingresos_bancarios_categorias_formato_monto($valor, $moneda)
{
    return $valor === null || $valor === '' ? '—' : $moneda . ' ' . number_format((float) $valor, 2, ',', '.');
}

function ingresos_bancarios_categorias_formato_fecha($valor)
{
    $fecha = DateTime::createFromFormat('!Y-m-d', (string) $valor);

    return $fecha instanceof DateTime ? $fecha->format('d/m/Y') : (string) $valor;
}

$reporte = null;
$errorReporte = '';
try {
    $reporte = ingresos_bancarios_categorias_cargar();
} catch (Exception $e) {
    $errorReporte = $e->getMessage();
}

$mesSeleccionado = isset($_GET['mes']) && is_string($_GET['mes']) ? $_GET['mes'] : 'todos';
$categoriaSeleccionada = isset($_GET['categoria']) && is_string($_GET['categoria']) ? $_GET['categoria'] : 'todas';
$bancoSeleccionado = isset($_GET['banco']) && is_string($_GET['banco']) ? $_GET['banco'] : 'todos';
$meses = $reporte === null ? array() : $reporte['meses'];
$categorias = $reporte === null ? ingresos_bancarios_categorias_lista() : $reporte['categorias'];
$filas = $reporte === null ? array() : $reporte['filas'];
$mesesPermitidos = array_merge(array('todos'), array_keys($meses));
$categoriasPermitidas = array_merge(array('todas'), array_keys($categorias));
if (!in_array($mesSeleccionado, $mesesPermitidos, true)) {
    $mesSeleccionado = 'todos';
}
if (!in_array($categoriaSeleccionada, $categoriasPermitidas, true)) {
    $categoriaSeleccionada = 'todas';
}

$bancosDisponibles = array();
foreach ($filas as $fila) {
    $bancosDisponibles[$fila['banco']] = $fila['banco'];
}
ksort($bancosDisponibles);
if ($bancoSeleccionado !== 'todos' && !isset($bancosDisponibles[$bancoSeleccionado])) {
    $bancoSeleccionado = 'todos';
}

$filasVisibles = array_values(array_filter($filas, function ($fila) use ($mesSeleccionado, $categoriaSeleccionada, $bancoSeleccionado) {
    return ($mesSeleccionado === 'todos' || $fila['mes'] === $mesSeleccionado)
        && ($categoriaSeleccionada === 'todas' || $fila['categoria'] === $categoriaSeleccionada)
        && ($bancoSeleccionado === 'todos' || $fila['banco'] === $bancoSeleccionado);
}));

$resumen = array();
foreach ($categorias as $clave => $nombre) {
    $resumen[$clave] = array('nombre' => $nombre, 'cantidad' => 0, 'bs' => 0.0, 'usd' => 0.0);
}
foreach ($filasVisibles as $fila) {
    $clave = $fila['categoria'];
    $resumen[$clave]['cantidad']++;
    if ($fila['monto_bs'] !== null) {
        $resumen[$clave]['bs'] += $fila['monto_bs'];
    }
    if ($fila['monto_usd'] !== null) {
        $resumen[$clave]['usd'] += $fila['monto_usd'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ingresos bancarios por categoría | ACM</title>
  <link rel="icon" type="image/jpeg" href="../images/acm-logo.jpeg">
  <link rel="stylesheet" href="../plugins/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="../plugins/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/concreto-reportes.css">
  <style>
    :root{--income-primary:#36566f;--income-border:#e2e8f0;--income-bg:#f4f6f8}
    body{background:var(--income-bg)}
    .income-page{max-width:1500px;padding-top:24px;padding-bottom:40px}
    .income-header{display:flex;align-items:center;justify-content:space-between;gap:18px;margin-bottom:22px}
    .income-heading h1{margin:0 0 7px;color:#1e293b;font-size:clamp(1.7rem,3vw,2.25rem);font-weight:800}
    .income-heading p{margin:0;color:#64748b}
    .income-nav{display:flex;flex-wrap:wrap;gap:8px}
    .income-nav a{padding:8px 12px;border-radius:6px;background:#fff;color:var(--income-primary);font-size:13px;font-weight:700;text-decoration:none}
    .income-note,.income-error{margin:0 0 18px;padding:14px 16px;border-radius:8px;line-height:1.55}
    .income-note{border-left:4px solid #d99a1a;background:#fff8e6;color:#5f4b1b}
    .income-error{border:1px solid #e6a8a8;background:#fff0f0;color:#8f2020}
    .income-panel{margin-bottom:20px;padding:18px;border:1px solid var(--income-border);border-radius:10px;background:#fff;box-shadow:0 4px 16px rgba(0,0,0,.04)}
    .income-panel h2{margin:0 0 14px;color:#1e293b;font-size:1.15rem;font-weight:800}
    .income-filters{display:flex;align-items:end;flex-wrap:wrap;gap:12px}
    .income-filters label{display:flex;min-width:190px;flex-direction:column;gap:5px;color:#526174;font-size:13px;font-weight:700}
    .income-filters select,.income-filters button{min-height:38px;padding:7px 10px;border:1px solid #bdc9d6;border-radius:6px;background:#fff;color:#243247}
    .income-filters button{border-color:var(--income-primary);background:var(--income-primary);color:#fff;font-weight:700;cursor:pointer}
    .income-table-wrap{overflow:auto}
    .income-table{width:100%;border-collapse:collapse;min-width:920px}
    .income-table th,.income-table td{padding:9px 10px;border-bottom:1px solid #e4e9ef;text-align:left;vertical-align:top}
    .income-table th{position:sticky;top:0;background:#f1f5f9;color:#364b62;font-size:12px}
    .income-table td{font-size:13px}
    .income-table small{display:block;margin-top:3px;color:#64748b}
    .income-table .money{white-space:nowrap;text-align:right}
    .income-count{margin:0 0 10px;color:#526174;font-size:13px}
    .income-empty{padding:22px;text-align:center;color:#64748b}
    .income-footer{padding:12px 0;color:#64748b;font-size:12px}
    @media(max-width:700px){.income-header{align-items:flex-start;flex-direction:column}.income-panel{padding:13px}.income-filters label,.income-filters select{width:100%}}
  </style>
</head>
<body>
<main class="container income-page">
  <header class="income-header">
    <div class="income-heading">
      <h1>Ingresos bancarios por categoría</h1>
      <p>Resumen y detalle de los libros bancarios disponibles de mayo a noviembre de 2026.</p>
    </div>
    <nav class="income-nav" aria-label="Navegación ACM">
      <a href="<?php echo ingresos_bancarios_categorias_esc($portalUrl); ?>">Portal ACM</a>
      <a href="<?php echo ingresos_bancarios_categorias_esc($semestresUrl); ?>">Períodos ACM</a>
    </nav>
  </header>

  <aside class="income-note">
    Las categorías se asignan según “Tipo de ingreso”. Agregados reúne piedra picada, arena, arena cernida, gravilla, granzón y ripio asfáltico; “Agregados 2” permanece separado. Las obras se reconocen por sus etiquetas de proyecto. Zelle/efectivo se conserva cuando está registrado en una hoja bancaria. Los montos en Bs y USD son columnas separadas y no se suman entre sí. Este módulo resume lo registrado en los libros, no concilia transferencias ni elimina posibles duplicados. Noviembre está limitado al día 10.
  </aside>

  <?php if ($errorReporte !== ''): ?>
    <div class="income-error" role="alert"><?php echo ingresos_bancarios_categorias_esc($errorReporte); ?></div>
  <?php else: ?>
    <section class="income-panel" aria-labelledby="filters-title">
      <h2 id="filters-title">Filtros</h2>
      <form class="income-filters" method="get">
        <label for="income-month">Mes
          <select id="income-month" name="mes">
            <option value="todos">Todos los meses</option>
            <?php foreach ($meses as $claveMes => $mes): ?>
              <option value="<?php echo ingresos_bancarios_categorias_esc($claveMes); ?>"<?php echo $mesSeleccionado === $claveMes ? ' selected' : ''; ?>><?php echo ingresos_bancarios_categorias_esc($mes['nombre']); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label for="income-category">Categoría
          <select id="income-category" name="categoria">
            <option value="todas">Todas las categorías</option>
            <?php foreach ($categorias as $clave => $nombre): ?>
              <option value="<?php echo ingresos_bancarios_categorias_esc($clave); ?>"<?php echo $categoriaSeleccionada === $clave ? ' selected' : ''; ?>><?php echo ingresos_bancarios_categorias_esc($nombre); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label for="income-bank">Banco / cuenta
          <select id="income-bank" name="banco">
            <option value="todos">Todos los bancos</option>
            <?php foreach ($bancosDisponibles as $claveBanco => $nombreBanco): ?>
              <option value="<?php echo ingresos_bancarios_categorias_esc($claveBanco); ?>"<?php echo $bancoSeleccionado === $claveBanco ? ' selected' : ''; ?>><?php echo ingresos_bancarios_categorias_esc($nombreBanco); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button type="submit">Aplicar filtros</button>
      </form>
    </section>

    <section class="income-panel" aria-labelledby="summary-title">
      <h2 id="summary-title">Resumen por categoría</h2>
      <div class="income-table-wrap">
        <table class="income-table">
          <thead><tr><th>Categoría</th><th class="money">Movimientos</th><th class="money">Total en Bs</th><th class="money">Total en USD</th></tr></thead>
          <tbody>
          <?php foreach ($resumen as $item): ?>
            <?php if ($item['cantidad'] === 0) { continue; } ?>
            <tr>
              <td><?php echo ingresos_bancarios_categorias_esc($item['nombre']); ?></td>
              <td class="money"><?php echo (int) $item['cantidad']; ?></td>
              <td class="money"><?php echo ingresos_bancarios_categorias_formato_monto($item['bs'], 'Bs.'); ?></td>
              <td class="money"><?php echo ingresos_bancarios_categorias_formato_monto($item['usd'], '$'); ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (count($filasVisibles) === 0): ?>
            <tr><td class="income-empty" colspan="4">No hay ingresos para los filtros seleccionados.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="income-panel" aria-labelledby="detail-title">
      <h2 id="detail-title">Detalle de movimientos</h2>
      <p class="income-count"><?php echo count($filasVisibles); ?> movimientos mostrados.</p>
      <div class="income-table-wrap">
        <table class="income-table">
          <thead><tr><th>Fecha</th><th>Categoría</th><th>Tipo registrado</th><th>Banco / cuenta</th><th>Cliente y detalle</th><th class="money">Monto Bs</th><th class="money">Monto USD</th><th>Origen</th></tr></thead>
          <tbody>
          <?php foreach ($filasVisibles as $fila): ?>
            <tr>
              <td><?php echo ingresos_bancarios_categorias_esc(ingresos_bancarios_categorias_formato_fecha($fila['fecha'])); ?><small><?php echo ingresos_bancarios_categorias_esc($fila['mes_nombre']); ?></small></td>
              <td><?php echo ingresos_bancarios_categorias_esc($categorias[$fila['categoria']]); ?></td>
              <td><?php echo ingresos_bancarios_categorias_esc($fila['tipo']); ?></td>
              <td><?php echo ingresos_bancarios_categorias_esc($fila['banco']); ?></td>
              <td><?php echo ingresos_bancarios_categorias_esc($fila['cliente']); ?><?php if ($fila['referencia'] !== ''): ?><small>Ref.: <?php echo ingresos_bancarios_categorias_esc($fila['referencia']); ?></small><?php endif; ?><?php if ($fila['descripcion'] !== ''): ?><small><?php echo ingresos_bancarios_categorias_esc($fila['descripcion']); ?></small><?php endif; ?></td>
              <td class="money"><?php echo ingresos_bancarios_categorias_formato_monto($fila['monto_bs'], 'Bs.'); ?></td>
              <td class="money"><?php echo ingresos_bancarios_categorias_formato_monto($fila['monto_usd'], '$'); ?></td>
              <td><?php echo ingresos_bancarios_categorias_esc($fila['hoja'] . ':' . $fila['fila']); ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (count($filasVisibles) === 0): ?>
            <tr><td class="income-empty" colspan="8">No hay movimientos para mostrar.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endif; ?>
</main>
<footer class="income-footer"><div class="container">Fuente: libros bancarios guardados en el sistema · Ingresos en Bs y USD presentados por separado.</div></footer>
</body>
</html>
