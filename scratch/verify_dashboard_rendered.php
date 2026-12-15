<?php
// Mock session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION['user'] = array('rol_id' => 1);
$_SERVER['SCRIPT_NAME'] = '/ingenieria_grupo_4/views/acm_dashboard.php';

ob_start();
include __DIR__ . '/../views/acm_dashboard.php';
$html = ob_get_clean();

echo "Longitud HTML: " . strlen($html) . "\n";
if (preg_match('/Total m³ Despachados<\/div>\s*<div class="dash-kpi-value">([^<]+)<\/div>/u', $html, $m)) {
    echo "Valor renderizado de Total m3: " . trim($m[1]) . "\n";
} else {
    echo "No encontró regex, buscando substring:\n";
    if (preg_match('/dash-kpi-value">([^<]+)<\/div>/', $html, $m2)) {
        echo "Primer kpi value: " . $m2[1] . "\n";
    }
}
