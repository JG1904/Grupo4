import sys

path = r'c:\laragon\www\ingenieria_grupo_4\bd\concreto_importador.php'
with open(path, 'rb') as f:
    content = f.read().decode('utf-8', errors='replace')

old_block = """        $headers = array(
            'A' => 'AÑO',
            'B' => 'FECHA',
            'C' => 'MES',
            'D' => 'NUMERO DE BOLETA',
            'E' => 'CLIENTE',
            'F' => 'CONCEPTO',
            'G' => 'TIPO',
            'H' => 'ABONO',
            'I' => 'CANTIDAD',
            'J' => 'P.U ($)',
            'K' => 'DESPACHO MONTO ($)',
            'L' => 'ABONO MONTO ($)',
            'M' => 'POR CANCELAR',
            'N' => 'TASA',
            'O' => 'BANCO',
            'P' => 'REFERENCIA',
            'Q' => 'DIVISA',
            'R' => 'OBRA',
            'S' => 'OBSERVACION'
        );
        foreach ($headers as $column => $expected) {
            $actual = self::normalizarTexto($rows[7][$column] ?? '');
            if ($actual !== self::normalizarTexto($expected)) {
                throw new RuntimeException('La fila de encabezados de MACRO no coincide con el formato esperado (columna ' . $column . ').');
            }
        }"""

new_block = """        $row7 = $rows[7] ?? array();
        $colMap = array();
        foreach ($row7 as $colLetter => $cellVal) {
            $norm = self::normalizarTexto($cellVal);
            if ($norm !== '') {
                $colMap[$norm] = $colLetter;
            }
        }

        $getCol = function($name, $fallback) use ($colMap) {
            return $colMap[$name] ?? $fallback;
        };

        $colAnio = $getCol('AÑO', $getCol('ANO', 'A'));
        $colFecha = $getCol('FECHA', 'B');
        $colMes = $getCol('MES', 'C');
        $colBoleta = $getCol('NUMERO DE BOLETA', $getCol('BOLETA', 'D'));
        $colCliente = $getCol('CLIENTE', 'E');
        $colConcepto = $getCol('CONCEPTO', 'F');
        $colTipo = $getCol('TIPO', 'G');
        $colAbono = $getCol('ABONO', 'H');
        $colCantidad = $colMap['CANTIDAD'] ?? $colMap['CANTIDAD '] ?? 'I';
        $colPU = $colMap['P.U ($)'] ?? $colMap['P.U'] ?? $colMap['PU ($)'] ?? 'J';
        $colDespacho = $colMap['DESPACHO MONTO ($)'] ?? $colMap['DESPACHO MONTO'] ?? 'K';
        $colMontoAbono = $colMap['ABONO MONTO ($)'] ?? $colMap['ABONO MONTO'] ?? 'L';
        $colPorCancelar = $getCol('POR CANCELAR', 'M');
        $colTasa = $getCol('TASA', 'N');
        $colBanco = $getCol('BANCO', 'O');
        $colRef = $getCol('REFERENCIA', 'P');
        $colDivisa = $getCol('DIVISA', 'Q');
        $colObra = $getCol('OBRA', 'R');
        $colObs = $getCol('OBSERVACION', 'S');"""

old_loop = """        for ($row = 8; $row <= $lastRow; $row++) {
            $values = array();
            foreach (array_keys($headers) as $column) {
                $values[$column] = $rows[$row][$column] ?? null;
            }"""

new_loop = """        for ($row = 8; $row <= $lastRow; $row++) {
            $rData = $rows[$row] ?? array();
            $values = array(
                'A' => $rData[$colAnio] ?? null,
                'B' => $rData[$colFecha] ?? null,
                'C' => $rData[$colMes] ?? null,
                'D' => $rData[$colBoleta] ?? null,
                'E' => $rData[$colCliente] ?? null,
                'F' => $rData[$colConcepto] ?? null,
                'G' => $rData[$colTipo] ?? null,
                'H' => $rData[$colAbono] ?? null,
                'I' => $rData[$colCantidad] ?? null,
                'J' => $rData[$colPU] ?? null,
                'K' => $rData[$colDespacho] ?? null,
                'L' => $rData[$colMontoAbono] ?? null,
                'M' => $rData[$colPorCancelar] ?? null,
                'N' => $rData[$colTasa] ?? null,
                'O' => $rData[$colBanco] ?? null,
                'P' => $rData[$colRef] ?? null,
                'Q' => $rData[$colDivisa] ?? null,
                'R' => $rData[$colObra] ?? null,
                'S' => $rData[$colObs] ?? null,
            );"""

# Normalize CRLF
content_norm = content.replace('\r\n', '\n')
old_block_norm = old_block.replace('\r\n', '\n')
old_loop_norm = old_loop.replace('\r\n', '\n')

if old_block_norm in content_norm and old_loop_norm in content_norm:
    content_norm = content_norm.replace(old_block_norm, new_block.replace('\r\n', '\n'), 1)
    content_norm = content_norm.replace(old_loop_norm, new_loop.replace('\r\n', '\n'), 1)
    with open(path, 'wb') as f:
        f.write(content_norm.replace('\n', '\r\n').encode('utf-8'))
    print("SUCCESS: Dynamic column mapping applied to concreto_importador.php")
else:
    print("ERROR: blocks not found")
