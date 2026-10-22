<?php
require_once "../bd/conexion.php";

$conexion = new cone();
$conn = $conexion->connect();

if (!$conn) {
    die("Error de conexión a la base de datos.");
}

$sql = "SELECT tablename FROM pg_tables WHERE schemaname = 'public'";
$result = pg_query($conn, $sql);

$tables = array();
while ($row = pg_fetch_row($result)) {
    $tables[] = $row[0];
}

$sqlScript = "";

foreach ($tables as $table) { 
    $query = "SELECT * FROM \"$table\"";
    $result = pg_query($conn, $query);
    
    if (!$result) continue;

    $columnCount = pg_num_fields($result); 

    while ($row = pg_fetch_row($result)) {
        $sqlScript .= "INSERT INTO \"$table\" VALUES(";
        for ($j = 0; $j < $columnCount; $j++) {
            
            if (isset($row[$j]) && $row[$j] !== null) {
                // Escapamos los caracteres especiales para evitar errores SQL
                $escaped = pg_escape_string($conn, $row[$j]);
                $sqlScript .= "'" . $escaped . "'";
            } else {
                $sqlScript .= "NULL";
            }

            // Separador de columnas corregido
            if ($j < ($columnCount - 1)) {
                $sqlScript .= ',';
            }
        }
        $sqlScript .= ");\n";
    }
    $sqlScript .= "\n"; 
}

if (!empty($sqlScript)) {
    $database_name = "ingenieria_grupo_4"; 
    $backup_file_name = $database_name . '_backup_' . date('Y-m-d_H-i-s') . '.sql';
    
    $fileHandler = fopen($backup_file_name, 'w+');
    fwrite($fileHandler, $sqlScript);
    fclose($fileHandler);

    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename=' . basename($backup_file_name));
    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($backup_file_name));
    ob_clean();
    flush();
    readfile($backup_file_name);
    
    unlink($backup_file_name); 
    exit();
} else {
    echo "No hay datos para respaldar.";
}
?>