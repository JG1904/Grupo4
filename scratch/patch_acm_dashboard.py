import sys

path = r'c:\laragon\www\ingenieria_grupo_4\views\acm_dashboard.php'
with open(path, 'rb') as f:
    content = f.read().decode('utf-8', errors='replace')

# 1. Update PHP logic (lines ~35 to ~185)
old_php_logic = """/* ── Semester period ─────────────────────────────────────────────── */
$fechaInicio = '2026-05-11';
$fechaFin    = '2026-11-10';
$semestreLabel = 'Semestre II — 11 May 2026 / 10 Nov 2026';

/* ── Common WHERE clause ─────────────────────────────────────────── */
$baseWhere = "fecha >= '$fechaInicio' AND fecha <= '$fechaFin' AND upper(trim(concepto)) != 'DESCUENTO'";

/* ── KPI queries ─────────────────────────────────────────────────── */
$kpi = array('total_m3' => 0, 'total_facturado' => 0, 'total_despachos' => 0, 'clientes_unicos' => 0);

if ($conn) {
    // Total m³ dispatched
    $q = @pg_query($conn, "SELECT COALESCE(SUM(cantidad), 0) as val FROM concreto_movimiento WHERE $baseWhere AND concepto = 'CONCRETO'");
    if ($q && ($r = pg_fetch_assoc($q))) $kpi['total_m3'] = (float) $r['val'];

    // Total $ invoiced
    $q = @pg_query($conn, "SELECT COALESCE(SUM(monto_despacho), 0) as val FROM concreto_movimiento WHERE $baseWhere AND concepto = 'CONCRETO'");
    if ($q && ($r = pg_fetch_assoc($q))) $kpi['total_facturado'] = (float) $r['val'];

    // Total dispatches
    $q = @pg_query($conn, "SELECT COUNT(*) as val FROM concreto_movimiento WHERE $baseWhere AND concepto = 'CONCRETO'");
    if ($q && ($r = pg_fetch_assoc($q))) $kpi['total_despachos'] = (int) $r['val'];

    // Unique clients
    $q = @pg_query($conn, "SELECT COUNT(DISTINCT cliente) as val FROM concreto_movimiento WHERE $baseWhere");
    if ($q && ($r = pg_fetch_assoc($q))) $kpi['clientes_unicos'] = (int) $r['val'];

    /* ── Chart 1: Top 5 concrete types (donut) ───────────────────── */
    $tiposConcretoLabels = array();
    $tiposConcretoData   = array();
    $q = @pg_query($conn, "
        SELECT tipo_concreto, SUM(cantidad) as vol
        FROM concreto_movimiento
        WHERE $baseWhere AND concepto = 'CONCRETO'
        GROUP BY tipo_concreto
        ORDER BY vol DESC
    ");
    $allTipos = array();
    if ($q) { while ($r = pg_fetch_assoc($q)) $allTipos[] = $r; }

    $totalVol = 0;
    foreach ($allTipos as $t) $totalVol += (float) $t['vol'];

    $otrosVol = 0;
    foreach ($allTipos as $i => $t) {
        if ($i < 5) {
            $tiposConcretoLabels[] = dash_esc($t['tipo_concreto'] ?: 'Sin tipo');
            $tiposConcretoData[]   = round((float) $t['vol'], 2);
        } else {
            $otrosVol += (float) $t['vol'];
        }
    }
    if ($otrosVol > 0) {
        $tiposConcretoLabels[] = 'Otros';
        $tiposConcretoData[]   = round($otrosVol, 2);
    }

    /* ── Chart 2: Monthly m³ trend (bar) ─────────────────────────── */
    $mensualLabels = array();
    $mensualData   = array();
    $q = @pg_query($conn, "
        SELECT mes, mes_nombre, SUM(cantidad) as vol
        FROM concreto_movimiento
        WHERE $baseWhere AND concepto = 'CONCRETO'
        GROUP BY mes, mes_nombre
        ORDER BY mes
    ");
    if ($q) {
        while ($r = pg_fetch_assoc($q)) {
            $mensualLabels[] = dash_esc($r['mes_nombre']);
            $mensualData[]   = round((float) $r['vol'], 2);
        }
    }

    /* ── Chart 3: Top 10 clients by volume (horizontal bar) ──────── */
    $clienteLabels = array();
    $clienteData   = array();
    $q = @pg_query($conn, "
        SELECT cliente, SUM(cantidad) as vol
        FROM concreto_movimiento
        WHERE $baseWhere AND concepto = 'CONCRETO'
        GROUP BY cliente
        ORDER BY vol DESC
        LIMIT 10
    ");"""

new_php_logic = """/* ── Semester period ─────────────────────────────────────────────── */
$fechaInicio = '2026-05-11';
$fechaFin    = '2026-11-10';
$semestreLabel = 'Semestre II — 11 May 2026 / 10 Nov 2026';

/* ── Consultar lotes de importacion disponibles ───────────────────── */
$importaciones = array();
if ($conn) {
    $qImp = @pg_query($conn, "SELECT id, archivo_movimientos, archivo_precios, fecha_carga, cantidad_registros FROM concreto_importacion ORDER BY id DESC");
    if ($qImp) {
        while ($r = pg_fetch_assoc($qImp)) {
            $importaciones[] = $r;
        }
    }
}

$importacionId = isset($_GET['importacion']) && is_numeric($_GET['importacion']) ? (int)$_GET['importacion'] : 0;
if ($importacionId <= 0 && !empty($importaciones)) {
    $importacionId = (int)$importaciones[0]['id'];
}

/* ── Common WHERE clause (filtrando estrictamente por importacion_id) */
$baseWhere = "importacion_id = $importacionId AND upper(trim(concepto)) != 'DESCUENTO' AND ((fecha >= '$fechaInicio' AND fecha <= '$fechaFin') OR (mes >= 5 AND mes <= 11 AND (fecha <= '$fechaFin' OR fecha IS NULL)))";

/* ── Condicion para identificar concreto (incluyendo mortero en nov) ─ */
$condConcreto = "(upper(trim(concepto)) = 'CONCRETO' OR upper(trim(tipo_concreto)) LIKE '%MORTERO%' OR upper(trim(concepto)) LIKE '%MORTERO%')";

/* ── KPI queries ─────────────────────────────────────────────────── */
$kpi = array('total_m3' => 0, 'total_facturado' => 0, 'total_despachos' => 0, 'clientes_unicos' => 0);

if ($conn) {
    // Total m³ dispatched
    $q = @pg_query($conn, "SELECT COALESCE(SUM(cantidad), 0) as val FROM concreto_movimiento WHERE $baseWhere AND $condConcreto");
    if ($q && ($r = pg_fetch_assoc($q))) $kpi['total_m3'] = (float) $r['val'];

    // Total $ invoiced
    $q = @pg_query($conn, "SELECT COALESCE(SUM(monto_despacho), 0) as val FROM concreto_movimiento WHERE $baseWhere AND $condConcreto");
    if ($q && ($r = pg_fetch_assoc($q))) $kpi['total_facturado'] = (float) $r['val'];

    // Total dispatches
    $q = @pg_query($conn, "SELECT COUNT(*) as val FROM concreto_movimiento WHERE $baseWhere AND $condConcreto");
    if ($q && ($r = pg_fetch_assoc($q))) $kpi['total_despachos'] = (int) $r['val'];

    // Unique clients
    $q = @pg_query($conn, "SELECT COUNT(DISTINCT cliente) as val FROM concreto_movimiento WHERE $baseWhere");
    if ($q && ($r = pg_fetch_assoc($q))) $kpi['clientes_unicos'] = (int) $r['val'];

    /* ── Chart 1: Top 5 concrete types (donut) ───────────────────── */
    $tiposConcretoLabels = array();
    $tiposConcretoData   = array();
    $q = @pg_query($conn, "
        SELECT COALESCE(tipo_concreto, 'Sin tipo') as tipo_concreto, SUM(cantidad) as vol
        FROM concreto_movimiento
        WHERE $baseWhere AND $condConcreto
        GROUP BY tipo_concreto
        ORDER BY vol DESC
    ");
    $allTipos = array();
    if ($q) { while ($r = pg_fetch_assoc($q)) $allTipos[] = $r; }

    $totalVol = 0;
    foreach ($allTipos as $t) $totalVol += (float) $t['vol'];

    $otrosVol = 0;
    foreach ($allTipos as $i => $t) {
        if ($i < 5) {
            $tiposConcretoLabels[] = dash_esc($t['tipo_concreto']);
            $tiposConcretoData[]   = round((float) $t['vol'], 2);
        } else {
            $otrosVol += (float) $t['vol'];
        }
    }
    if ($otrosVol > 0) {
        $tiposConcretoLabels[] = 'Otros';
        $tiposConcretoData[]   = round($otrosVol, 2);
    }

    /* ── Chart 2: Monthly m³ trend (bar) ─────────────────────────── */
    $mensualLabels = array();
    $mensualData   = array();
    $q = @pg_query($conn, "
        SELECT mes, mes_nombre, SUM(cantidad) as vol
        FROM concreto_movimiento
        WHERE $baseWhere AND $condConcreto
        GROUP BY mes, mes_nombre
        ORDER BY mes
    ");
    if ($q) {
        while ($r = pg_fetch_assoc($q)) {
            $mensualLabels[] = dash_esc($r['mes_nombre']);
            $mensualData[]   = round((float) $r['vol'], 2);
        }
    }

    /* ── Chart 3: Top 10 clients by volume (horizontal bar) ──────── */
    $clienteLabels = array();
    $clienteData   = array();
    $q = @pg_query($conn, "
        SELECT cliente, SUM(cantidad) as vol
        FROM concreto_movimiento
        WHERE $baseWhere AND $condConcreto
        GROUP BY cliente
        ORDER BY vol DESC
        LIMIT 10
    ");"""

# Normalize
content_norm = content.replace('\r\n', '\n')
old_php_norm = old_php_logic.replace('\r\n', '\n')
new_php_norm = new_php_logic.replace('\r\n', '\n')

if old_php_norm in content_norm:
    content_norm = content_norm.replace(old_php_norm, new_php_norm, 1)
    print("PHP queries updated OK")
else:
    print("ERROR: old_php_logic not found")

# 2. Add selector bar in HTML
old_hero = """  <!-- Hero -->
  <section class="dash-hero">
    <span class="dash-badge"><i class="fas fa-chart-line mr-1"></i> Dashboard Analítico &middot; Concreto Premezclado</span>
    <h1>Resumen Operativo de Despachos</h1>
    <p><?php echo dash_esc($semestreLabel); ?> &mdash; Indicadores clave de producción, facturación y cartera de clientes de la planta de concreto premezclado.</p>
  </section>"""

new_hero = """  <!-- Hero -->
  <section class="dash-hero">
    <span class="dash-badge"><i class="fas fa-chart-line mr-1"></i> Dashboard Analítico &middot; Concreto Premezclado</span>
    <h1>Resumen Operativo de Despachos</h1>
    <p><?php echo dash_esc($semestreLabel); ?> &mdash; Indicadores clave de producción, facturación y cartera de clientes de la planta de concreto premezclado.</p>
  </section>

  <!-- Barra de Lote Activo y Selector -->
  <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:14px 20px;margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:15px;box-shadow:0 2px 8px rgba(0,0,0,0.04);">
    <div style="display:flex;align-items:center;gap:10px;">
      <i class="fas fa-database" style="color:var(--acm-primary);font-size:18px;"></i>
      <span style="font-size:13px;font-weight:700;color:#334155;">Lote de Importación Activo:</span>
      <form method="GET" action="acm_dashboard.php" style="margin:0;display:inline-block;">
        <select name="importacion" onchange="this.form.submit()" style="font-size:13px;font-weight:600;padding:6px 14px;border:1px solid #cbd5e1;border-radius:6px;background:#f8fafc;color:#1e293b;cursor:pointer;">
          <?php foreach ($importaciones as $imp): ?>
            <option value="<?php echo $imp['id']; ?>" <?php echo ((int)$imp['id'] === $importacionId) ? 'selected' : ''; ?>>
              Lote #<?php echo $imp['id']; ?> &mdash; <?php echo dash_esc($imp['archivo_movimientos']); ?> (<?php echo date('d/m/Y H:i', strtotime($imp['fecha_carga'])); ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
    <div style="font-size:12px;color:#64748b;font-weight:600;">
      <i class="far fa-calendar-alt mr-1"></i> Período Semestral: 11 May 2026 &ndash; 10 Nov 2026
    </div>
  </div>"""

old_hero_norm = old_hero.replace('\r\n', '\n')
new_hero_norm = new_hero.replace('\r\n', '\n')

if old_hero_norm in content_norm:
    content_norm = content_norm.replace(old_hero_norm, new_hero_norm, 1)
    print("Hero selector bar added OK")
else:
    print("ERROR: old_hero not found")

with open(path, 'wb') as f:
    f.write(content_norm.replace('\n', '\r\n').encode('utf-8'))
print("acm_dashboard.php written successfully")
