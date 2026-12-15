<?php
// Analyze the new price file structure
$path = 'C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/media_1794925102753_a5b81ea2.xlsx';

$zip = new ZipArchive();
if ($zip->open($path) !== true) {
    die("Cannot open file\n");
}

// Read workbook to get sheet names
$wb = $zip->getFromName('xl/workbook.xml');
$doc = new DOMDocument();
$doc->loadXML($wb);
$ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

echo "=== SHEET NAMES ===\n";
foreach ($doc->getElementsByTagNameNS($ns, 'sheet') as $sheet) {
    echo "  " . $sheet->getAttribute('name') . " (rId=" . $sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id') . ")\n";
}

// Read shared strings
$ssXml = $zip->getFromName('xl/sharedStrings.xml');
$ssDoc = new DOMDocument();
$ssDoc->loadXML($ssXml);
$strings = array();
foreach ($ssDoc->getElementsByTagNameNS($ns, 'si') as $si) {
    $text = '';
    foreach ($si->getElementsByTagNameNS($ns, 't') as $t) {
        $text .= $t->textContent;
    }
    $strings[] = $text;
}

// Read relationships to map sheets
$relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
$relsDoc = new DOMDocument();
$relsDoc->loadXML($relsXml);
$relNs = 'http://schemas.openxmlformats.org/package/2006/relationships';
$sheetPaths = array();
foreach ($relsDoc->getElementsByTagNameNS($relNs, 'Relationship') as $rel) {
    $target = $rel->getAttribute('Target');
    if (strpos($target, '/') !== 0) $target = 'xl/' . $target;
    $sheetPaths[$rel->getAttribute('Id')] = ltrim($target, '/');
}

// Find and read the RESUMEN CONCRETO sheet
foreach ($doc->getElementsByTagNameNS($ns, 'sheet') as $sheet) {
    $name = $sheet->getAttribute('name');
    if (stripos($name, 'RESUMEN CONCRETO') !== 0) continue;
    
    $rId = $sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
    $sheetPath = $sheetPaths[$rId] ?? null;
    if (!$sheetPath) { echo "No path for $name\n"; continue; }
    
    echo "\n=== READING SHEET: $name (path: $sheetPath) ===\n";
    $sheetXml = $zip->getFromName($sheetPath);
    $sheetDoc = new DOMDocument();
    $sheetDoc->loadXML($sheetXml);
    
    // Read all cells
    $rows = array();
    foreach ($sheetDoc->getElementsByTagNameNS($ns, 'row') as $rowNode) {
        $rowNum = (int) $rowNode->getAttribute('r');
        foreach ($rowNode->getElementsByTagNameNS($ns, 'c') as $cell) {
            $ref = strtoupper($cell->getAttribute('r'));
            preg_match('/^([A-Z]+)(\d+)$/', $ref, $m);
            if (!$m) continue;
            $col = $m[1];
            
            $type = $cell->getAttribute('t');
            if ($type === 'inlineStr') {
                $val = '';
                foreach ($cell->getElementsByTagNameNS($ns, 't') as $t) $val .= $t->textContent;
            } else {
                $vNode = $cell->getElementsByTagNameNS($ns, 'v')->item(0);
                $val = $vNode ? $vNode->textContent : '';
                if ($type === 's') $val = $strings[(int)$val] ?? '';
            }
            $rows[$rowNum][$col] = $val;
        }
    }
    ksort($rows);
    
    // Print first 20 rows to see structure
    echo "--- ROWS 1-25 (all columns) ---\n";
    for ($r = 1; $r <= 25; $r++) {
        if (!isset($rows[$r])) continue;
        $cells = $rows[$r];
        ksort($cells);
        $parts = array();
        foreach ($cells as $c => $v) {
            $display = trim((string)$v);
            if ($display !== '') $parts[] = "$c=" . substr($display, 0, 50);
        }
        echo "  Row $r: " . implode(' | ', $parts) . "\n";
    }
    
    // Find column headers - especially row 3 (period headers), row 4 (product names), row 5 (P.U), row 6 (prices)
    echo "\n--- ROW 3 (Period Headers) ---\n";
    if (isset($rows[3])) {
        ksort($rows[3]);
        foreach ($rows[3] as $c => $v) {
            if (trim($v) !== '') echo "  $c: $v\n";
        }
    }
    echo "\n--- ROW 4 (Product/Type Names) ---\n";
    if (isset($rows[4])) {
        ksort($rows[4]);
        foreach ($rows[4] as $c => $v) {
            if (trim($v) !== '') echo "  $c: $v\n";
        }
    }
    echo "\n--- ROW 5 (P.U. Headers) ---\n";
    if (isset($rows[5])) {
        ksort($rows[5]);
        foreach ($rows[5] as $c => $v) {
            if (trim($v) !== '') echo "  $c: $v\n";
        }
    }
    echo "\n--- ROW 6 (Prices) ---\n";
    if (isset($rows[6])) {
        ksort($rows[6]);
        foreach ($rows[6] as $c => $v) {
            if (trim($v) !== '') echo "  $c: $v\n";
        }
    }
    echo "\n--- ROW 7 ---\n";
    if (isset($rows[7])) {
        ksort($rows[7]);
        foreach ($rows[7] as $c => $v) {
            if (trim($v) !== '') echo "  $c: $v\n";
        }
    }
    
    // Show component rows (8-14 in old format, could be more now)
    echo "\n--- COMPONENT ROWS (Col A, rows 8-30) ---\n";
    for ($r = 8; $r <= 30; $r++) {
        if (!isset($rows[$r])) continue;
        $label = trim($rows[$r]['A'] ?? '');
        if ($label !== '') echo "  Row $r: A=$label\n";
        // Also show any other non-empty cols
        foreach ($rows[$r] as $c => $v) {
            if ($c === 'A') continue;
            if (trim($v) !== '') echo "    $c=$v\n";
        }
    }
    
    // Check the max row count
    $maxRow = max(array_keys($rows));
    echo "\n--- Max row: $maxRow ---\n";
    
    // Show the last rows that might have additional references
    echo "\n--- ROWS 15-40 (looking for additionals, services, etc) ---\n";
    for ($r = 15; $r <= 40; $r++) {
        if (!isset($rows[$r])) continue;
        $cells = $rows[$r];
        ksort($cells);
        $parts = array();
        foreach ($cells as $c => $v) {
            $display = trim((string)$v);
            if ($display !== '') $parts[] = "$c=" . substr($display, 0, 60);
        }
        if (count($parts) > 0) echo "  Row $r: " . implode(' | ', $parts) . "\n";
    }
}

$zip->close();
