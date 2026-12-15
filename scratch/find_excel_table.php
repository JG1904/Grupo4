<?php
$files = glob('C:/Users/admin/.gemini/antigravity/brain/1a89212a-31d1-4be5-b12a-3eb1df5dd32f/.user_uploaded/*.xls*');

foreach ($files as $f) {
    echo "Checking: " . basename($f) . "\n";
    $zip = new ZipArchive();
    if ($zip->open($f) === true) {
        $ss = $zip->getFromName('xl/sharedStrings.xml');
        if ($ss && strpos($ss, 'MAYO CONCRETO') !== false) {
            echo "  -> Encontrado 'MAYO CONCRETO' en sharedStrings de " . basename($f) . "\n";
        }
        $zip->close();
    }
}
