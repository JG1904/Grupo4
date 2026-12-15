<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['user'] = array('rol_id' => 1);
$_SERVER['SCRIPT_NAME'] = '/ingenieria_grupo_4/views/acm_dashboard.php';

ob_start();
include __DIR__ . '/../views/acm_dashboard.php';
$html = ob_get_clean();

// Check chart JSON data embedded in the script tags
preg_match_all('/data:\s*(\[[^\]]+\])/', $html, $matches);
echo "Chart datasets found: " . count($matches[1]) . "\n";
foreach ($matches[1] as $idx => $ds) {
    echo "  Dataset $idx: $ds\n";
}
