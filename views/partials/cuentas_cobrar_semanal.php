<?php
$cxcSemanalResultado = isset($cxcSemanalResultado) && is_array($cxcSemanalResultado)
    ? $cxcSemanalResultado
    : array('semanas' => array(), 'fechas_invalidas' => 0);
$cxcSemanalEscape = function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$cxcSemanalDinero = function ($value, $moneda = 'US$') {
    return $value === null || $value === ''
        ? 'No disponible'
        : $moneda . ' ' . number_format((float) $value, 2, ',', '.');
};
?>
<section class="cxc-weekly-panel" aria-labelledby="cxc-weekly-title-<?php echo $cxcSemanalEscape($cxcSemanalId); ?>">
  <h2 id="cxc-weekly-title-<?php echo $cxcSemanalEscape($cxcSemanalId); ?>">Cuentas por cobrar por semana · <?php echo $cxcSemanalEscape($cxcSemanalArea); ?></h2>
  <p class="cxc-weekly-note"><?php echo $cxcSemanalEscape($cxcSemanalNota); ?> <?php echo !empty($cxcSemanalModoCliente) ? 'Despachos y abonos se agrupan de lunes a domingo según la fecha de cada movimiento.' : 'Las semanas se agrupan de lunes a domingo según la fecha del despacho. Los abonos sin asociación inequívoca se muestran aparte y no se distribuyen entre despachos.'; ?></p>
  <?php if ($cxcSemanalResultado['fechas_invalidas'] > 0): ?>
  <p class="cxc-weekly-warning" role="status"><?php echo (int) $cxcSemanalResultado['fechas_invalidas']; ?> movimiento(s) se omitieron del desglose semanal porque la fuente no contiene una fecha válida.</p>
  <?php endif; ?>
  <?php if (empty($cxcSemanalResultado['semanas'])): ?>
  <p class="cxc-weekly-empty">No hay despachos o abonos para el rango de fechas seleccionado.</p>
  <?php else: ?>
  <?php foreach ($cxcSemanalResultado['semanas'] as $semana): ?>
  <details class="cxc-weekly-week">
    <summary>
      <span>Semana <?php echo $cxcSemanalEscape(date('d/m/Y', strtotime($semana['inicio']))); ?> – <?php echo $cxcSemanalEscape(date('d/m/Y', strtotime($semana['fin']))); ?></span>
      <?php if (!empty($cxcSemanalModoCliente)): ?>
      <span class="cxc-weekly-totals">Despachado: <?php echo $cxcSemanalDinero($semana['total_despachado_usd']); ?> · Abonado: <?php echo $cxcSemanalDinero($semana['total_abonos_usd']); ?> · Bs. abonados/equivalentes: <?php echo $semana['total_abonos_bs'] !== null ? number_format((float) $semana['total_abonos_bs'], 2, ',', '.') : 'No disponible'; ?> · CxC: <?php echo $cxcSemanalDinero($semana['total_saldo_pendiente_usd']); ?></span>
      <?php else: ?>
      <span class="cxc-weekly-totals">Saldo pendiente: <?php echo $semana['despachos_con_saldo'] === count($semana['despachos']) && count($semana['despachos']) > 0 ? $cxcSemanalDinero($semana['total_saldo_pendiente_usd']) : (!empty($cxcSemanalMostrarAbonoAplicado) && $semana['total_abono_aplicado_usd'] > 0 ? $cxcSemanalDinero(0) : 'No disponible'); ?><?php if (!empty($cxcSemanalMostrarAbonoAplicado)): ?> · Abonos aplicados: <?php echo $cxcSemanalDinero($semana['total_abono_aplicado_usd']); ?><?php endif; ?> · Abonos sin asociar: <?php echo $cxcSemanalDinero($semana['total_abonos_usd']); ?><?php if ($semana['total_abonos_bs'] > 0): ?> · Bs. <?php echo number_format($semana['total_abonos_bs'], 2, ',', '.'); ?><?php endif; ?></span>
      <?php endif; ?>
    </summary>
    <div class="cxc-weekly-content">
      <?php if (!empty($cxcSemanalModoCliente)): ?>
      <h3>Despachos − abonos = cuentas por cobrar (por cliente)</h3>
      <?php if (empty($semana['conciliacion'])): ?>
      <p class="cxc-weekly-empty">No hay movimientos para conciliar esta semana.</p>
      <?php else: ?>
      <div class="cxc-weekly-table-wrap">
        <table class="cxc-weekly-table">
          <thead><tr><th>Cliente</th><th>Despachado (USD)</th><th>Abonado (USD)</th><th>Abonos (Bs.)</th><th>CxC (USD)</th><th>Resultado</th><th>Desglose</th></tr></thead>
          <tbody>
          <?php foreach ($semana['conciliacion'] as $cliente): ?>
            <tr>
              <td><?php echo $cxcSemanalEscape($cliente['cliente']); ?></td>
              <td><?php echo $cxcSemanalDinero($cliente['despachado_usd']); ?></td>
              <td><?php echo $cxcSemanalDinero($cliente['abonos_usd']); ?></td>
              <td><?php echo $cliente['abonos_bs'] !== null ? number_format((float) $cliente['abonos_bs'], 2, ',', '.') : 'No disponible'; ?></td>
              <td><?php echo $cxcSemanalDinero($cliente['saldo_usd']); ?></td>
              <td><?php echo $cliente['saldo_usd'] > 0 ? 'Por cobrar' : ($cliente['despachado_usd'] > 0 ? 'Saldado' : 'Abono sin despacho'); ?></td>
              <td>
                <details class="cxc-weekly-detail">
                  <summary>Ver desglose</summary>
                  <?php if (!empty($cliente['despachos'])): ?>
                  <h4>Despachos</h4>
                  <div class="cxc-weekly-table-wrap">
                    <table class="cxc-weekly-table">
                      <thead><tr><th>Fecha</th><th>Boleta</th><th>Detalle</th><th>Despacho USD</th></tr></thead>
                      <tbody>
                      <?php foreach ($cliente['despachos'] as $despacho): ?>
                        <tr>
                          <td><?php echo $cxcSemanalEscape(date('d/m/Y', strtotime($despacho['fecha']))); ?></td>
                          <td><?php echo $cxcSemanalEscape($despacho['boleta'] !== '' ? $despacho['boleta'] : 'Sin boleta'); ?></td>
                          <td><?php echo $cxcSemanalEscape($despacho['detalle'] !== '' ? $despacho['detalle'] : 'Despacho'); ?></td>
                          <td><?php echo $cxcSemanalDinero($despacho['monto_usd']); ?></td>
                        </tr>
                      <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                  <?php endif; ?>
                  <?php if (!empty($cliente['abonos'])): ?>
                  <h4>Abonos</h4>
                  <div class="cxc-weekly-table-wrap">
                    <table class="cxc-weekly-table">
                      <thead><tr><th>Fecha</th><th>Boleta</th><th>Referencia</th><th>Abono USD</th><th>Abono/equiv. Bs.</th><th>Tasa BCV</th></tr></thead>
                      <tbody>
                      <?php foreach ($cliente['abonos'] as $abono): ?>
                        <tr>
                          <td><?php echo $cxcSemanalEscape(date('d/m/Y', strtotime($abono['fecha']))); ?></td>
                          <td><?php echo $cxcSemanalEscape($abono['boleta'] !== '' ? $abono['boleta'] : 'Sin boleta'); ?></td>
                          <td><?php echo $cxcSemanalEscape($abono['referencia'] !== '' ? $abono['referencia'] : 'Sin referencia'); ?></td>
                          <td><?php echo $cxcSemanalDinero($abono['monto_usd']); ?></td>
                          <td>
                            <?php echo $cxcSemanalDinero($abono['monto_bs'], 'Bs.'); ?>
                            <?php if ($abono['monto_bs'] !== null): ?>
                              <small>(<?php echo $cxcSemanalEscape($abono['monto_bs_tipo'] !== '' ? $abono['monto_bs_tipo'] : 'registrado'); ?>)</small>
                              <?php if ($abono['tasa_bcv'] !== null && $abono['monto_usd'] > 0): ?>
                                <small><?php echo $cxcSemanalDinero($abono['monto_usd']); ?> × <?php echo number_format((float) $abono['tasa_bcv'], 4, ',', '.'); ?></small>
                              <?php endif; ?>
                            <?php endif; ?>
                          </td>
                          <td><?php echo $abono['tasa_bcv'] !== null ? number_format((float) $abono['tasa_bcv'], 4, ',', '.') : 'No disponible'; ?></td>
                        </tr>
                      <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                  <?php endif; ?>
                </details>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
      <?php else: ?>
      <h3>Despachos</h3>
      <?php if (empty($semana['despachos'])): ?>
      <p class="cxc-weekly-empty"><?php echo !empty($cxcSemanalMostrarAbonoAplicado) && $semana['total_abono_aplicado_usd'] > 0 ? 'No hay despachos pendientes esta semana.' : 'No hay despachos registrados esta semana.'; ?></p>
      <?php else: ?>
      <div class="cxc-weekly-table-wrap">
        <table class="cxc-weekly-table">
          <thead><tr><th>Fecha</th><th>Boleta</th><th>Cliente</th><th>Detalle</th><th>Despachado (USD)</th><?php if (!empty($cxcSemanalMostrarAbonoAplicado)): ?><th>Abono aplicado (USD)</th><?php endif; ?><th>Saldo pendiente (USD)</th></tr></thead>
          <tbody>
          <?php foreach ($semana['despachos'] as $despacho): ?>
            <tr>
              <td><?php echo $cxcSemanalEscape(date('d/m/Y', strtotime($despacho['fecha']))); ?></td>
              <td><?php echo $cxcSemanalEscape($despacho['boleta'] !== '' ? $despacho['boleta'] : 'Sin boleta'); ?></td>
              <td><?php echo $cxcSemanalEscape($despacho['cliente']); ?></td>
              <td><?php echo $cxcSemanalEscape($despacho['detalle']); ?></td>
              <td><?php echo $cxcSemanalDinero($despacho['monto_usd']); ?></td>
              <?php if (!empty($cxcSemanalMostrarAbonoAplicado)): ?><td><?php echo $cxcSemanalDinero($despacho['abono_aplicado_usd'] ?? 0); ?></td><?php endif; ?>
              <td><?php echo $cxcSemanalDinero($despacho['saldo_usd']); ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
      <h3>Abonos sin asociar</h3>
      <?php if (empty($semana['abonos'])): ?>
      <p class="cxc-weekly-empty">No hay abonos registrados esta semana.</p>
      <?php else: ?>
      <div class="cxc-weekly-table-wrap">
        <table class="cxc-weekly-table">
          <thead><tr><th>Fecha</th><th>Boleta</th><th>Cliente</th><th>Referencia</th><th>Abono (USD)</th><th>Bs. recibido / equiv. BCV</th></tr></thead>
          <tbody>
          <?php foreach ($semana['abonos'] as $abono): ?>
            <tr>
              <td><?php echo $cxcSemanalEscape(date('d/m/Y', strtotime($abono['fecha']))); ?></td>
              <td><?php echo $cxcSemanalEscape($abono['boleta'] !== '' ? $abono['boleta'] : 'Sin boleta'); ?></td>
              <td><?php echo $cxcSemanalEscape($abono['cliente']); ?></td>
              <td><?php echo $cxcSemanalEscape($abono['referencia']); ?></td>
              <td><?php echo $cxcSemanalDinero($abono['monto_usd']); ?></td>
              <td><?php echo $cxcSemanalDinero($abono['monto_bs'], 'Bs.'); ?><?php if ($abono['monto_bs'] !== null): ?> <small>(<?php echo ($abono['monto_bs_tipo'] ?? '') === 'bcv' ? 'BCV' : 'registrado'; ?>)</small><?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </details>
  <?php endforeach; ?>
  <?php endif; ?>
</section>
