<?php

require_once dirname(__DIR__) . '/vendor/autoload.php';

class obra_gasto_libro_filtro implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter
{
  public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
  {
    return $row <= 10000 && \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($columnAddress) <= 22;
  }
}

class obra_gasto_documentos
{
  const MAX_FILE_SIZE = 10485760;
  const MAX_ROWS = 2000;

  public static function leer($reporte, $libro)
  {
    self::validarArchivo($reporte, 'pdf');
    self::validarArchivo($libro, 'xlsx');

    $compras = self::leerReporteObra($reporte['tmp_name']);
    $facturas = self::leerLibroCompras($libro['tmp_name'], $compras);

    return array(
      'reporte' => $compras['metadata'],
      'registros' => self::cruzar($compras['registros'], $facturas)
    );
  }

  private static function validarArchivo($archivo, $extension)
  {
    if (!is_array($archivo) || !isset($archivo['error'], $archivo['tmp_name'], $archivo['name'], $archivo['size']) ||
        $archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name']) ||
        $archivo['size'] < 1 || $archivo['size'] > self::MAX_FILE_SIZE ||
        strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION)) !== $extension) {
      throw new RuntimeException('Selecciona un PDF de gastos por obra y un Excel .xlsx del libro de compras. Cada archivo debe pesar hasta 10 MB.');
    }
  }

  private static function leerReporteObra($ruta)
  {
    try {
      $documento = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
    } catch (\Exception $exception) {
      error_log('No se pudo leer el reporte de gastos por obra: ' . $exception->getMessage());
      throw new RuntimeException('No se pudo leer el reporte PDF. Verifica que no esté dañado y vuelve a intentarlo.');
    }
    if (count($documento->getPages()) > 100) {
      throw new RuntimeException('El reporte PDF supera el límite de 100 páginas.');
    }

    $textoPrimeraPagina = $documento->getPages()[0]->getText();
    $desde = null;
    $hasta = null;
    if (preg_match('/Desde\s+(\d{1,2}\/\d{1,2}\/\d{4})\s+Hasta\s+(\d{1,2}\/\d{1,2}\/\d{4})/i', $textoPrimeraPagina, $rango)) {
      $desde = self::fechaPdf($rango[1]);
      $hasta = self::fechaPdf($rango[2]);
    }
    $obra = '';
    if (preg_match('/Obra:\s*Desde\s+(\d+)\s+Hasta\s+(\d+)/i', $textoPrimeraPagina, $rangoObra)) {
      $obra = $rangoObra[1] . '–' . $rangoObra[2];
    }

    $registros = array();
    $categoriaActual = '';
    foreach ($documento->getPages() as $pagina) {
      $filas = self::filasPdf($pagina->getDataTm());
      $actual = null;
      foreach ($filas as $fila) {
        $fecha = self::fechaEnFila($fila);
        $rif = self::rifEnFila($fila);
        if ($fecha !== null && $rif !== null) {
          $descripcionAnterior = self::textoEnRango($fila, 0, 65);
          if ($actual !== null && $descripcionAnterior !== '' &&
              !preg_match('/^[\d.,\-\/]+$/', $descripcionAnterior)) {
            $actual['descripcion'] = trim($actual['descripcion'] . ' ' . $descripcionAnterior);
          }
          if ($actual !== null) {
            $registros[] = $actual;
          }
          $actual = self::registroPdf($fila, $fecha, $rif, $categoriaActual);
          if (count($registros) >= self::MAX_ROWS) {
            throw new RuntimeException('El reporte tiene demasiados movimientos para una sola importación.');
          }
          continue;
        }

        $textoFila = implode(' ', array_column($fila, 'texto'));
        if (stripos($textoFila, 'Sub-Totales:') !== false || stripos($textoFila, 'Subtotales:') !== false) {
          if ($actual !== null) {
            $registros[] = $actual;
            $actual = null;
          }
          continue;
        }

        if ($actual === null) {
          $posibleCategoria = self::textoEnRango($fila, 0, 65);
          if ($posibleCategoria !== '' && preg_match('/[A-Za-zÁÉÍÓÚÑ]/u', $posibleCategoria) &&
              stripos($posibleCategoria, 'Obra:') === false && !self::esEncabezadoPdf($posibleCategoria)) {
            $categoriaActual = trim($posibleCategoria);
          }
          continue;
        }

        foreach ($fila as $elemento) {
          $texto = trim($elemento['texto']);
          if ($texto === '' || preg_match('/^[\d.,\-\/]+$/', $texto) ||
              stripos($texto, 'Sub-Totales:') !== false || stripos($texto, 'Subtotales:') !== false ||
              self::esEncabezadoPdf($texto)) {
            continue;
          }
          if ($elemento['x'] < 310) {
            $actual['descripcion'] = trim($actual['descripcion'] . ' ' . $texto);
          }
        }
      }
      if ($actual !== null) {
        $registros[] = $actual;
      }
    }

    $registros = array_values(array_filter($registros, function ($registro) {
      return $registro['monto_neto_pdf_bs'] > 0 && $registro['rif_proveedor'] !== '';
    }));
    if (!$registros) {
      throw new RuntimeException('No se encontraron movimientos en el reporte PDF. Confirma que sea el reporte de compras por artículo por obra.');
    }
    if (!$desde || !$hasta) {
      $fechas = array_column($registros, 'fecha');
      sort($fechas);
      $desde = reset($fechas);
      $hasta = end($fechas);
    }

    return array(
      'metadata' => array('desde' => $desde, 'hasta' => $hasta, 'obra' => $obra),
      'registros' => $registros
    );
  }

  private static function filasPdf($elementos)
  {
    $elementosValidos = array();
    foreach ($elementos as $elemento) {
      if (!isset($elemento[0][4], $elemento[0][5]) || !is_string($elemento[1]) || trim($elemento[1]) === '') {
        continue;
      }
      $elementosValidos[] = array(
        'x' => (float) $elemento[0][4],
        'y' => (float) $elemento[0][5],
        'texto' => trim($elemento[1])
      );
    }
    usort($elementosValidos, function ($a, $b) {
      return $b['y'] <=> $a['y'];
    });

    $filas = array();
    foreach ($elementosValidos as $elemento) {
      $ultima = count($filas) - 1;
      if ($ultima >= 0 && abs($filas[$ultima]['y'] - $elemento['y']) <= 1.2) {
        $filas[$ultima]['elementos'][] = $elemento;
        continue;
      }
      $filas[] = array('y' => $elemento['y'], 'elementos' => array($elemento));
    }

    $resultado = array();
    foreach ($filas as $fila) {
      usort($fila['elementos'], function ($a, $b) {
        return $a['x'] <=> $b['x'];
      });
      $resultado[] = $fila['elementos'];
    }
    return $resultado;
  }

  private static function registroPdf($fila, $fecha, $rif, $categoria)
  {
    $documentos = array();
    $montos = array();
    $proveedor = '';
    foreach ($fila as $elemento) {
      $texto = trim($elemento['texto']);
      if ($elemento['x'] >= 60 && $elemento['x'] < 125 && preg_match('/^\d{4,20}$/', $texto)) {
        $documentos[] = $texto;
      } elseif ($elemento['x'] >= 160 && $elemento['x'] < 240) {
        $monto = self::numero($texto);
        if ($monto !== null) {
          $montos[] = $monto;
        }
      } elseif ($elemento['x'] >= 240 && $elemento['x'] < 310) {
        $monto = self::numero($texto);
        if ($monto !== null) {
          $montos[] = $monto;
        }
      } elseif ($elemento['x'] >= 540 && !preg_match('/^\d+$/', $texto)) {
        $proveedor = trim($proveedor . ' ' . $texto);
      }
    }

    $documentoNumero = '';
    foreach ($documentos as $documento) {
      if (strlen($documento) > strlen($documentoNumero)) {
        $documentoNumero = $documento;
      }
    }
    return array(
      'fecha' => $fecha,
      'categoria_reporte' => $categoria,
      'numero_documento_pdf' => $documentoNumero,
      'rif_proveedor' => $rif,
      'proveedor' => trim($proveedor),
      'descripcion' => '',
      'monto_neto_pdf_bs' => $montos[0] ?? 0,
      'monto_pdf_usd' => $montos[1] ?? null
    );
  }

  private static function textoEnRango($fila, $desde, $hasta)
  {
    $textos = array();
    foreach ($fila as $elemento) {
      if ($elemento['x'] >= $desde && $elemento['x'] < $hasta && trim($elemento['texto']) !== '') {
        $textos[] = trim($elemento['texto']);
      }
    }
    return trim(implode(' ', $textos));
  }

  private static function fechaEnFila($fila)
  {
    foreach ($fila as $elemento) {
      if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', trim($elemento['texto']))) {
        return self::fechaPdf($elemento['texto']);
      }
    }
    return null;
  }

  private static function fechaPdf($fecha)
  {
    $partes = explode('/', trim((string) $fecha));
    if (count($partes) !== 3 || !checkdate((int) $partes[0], (int) $partes[1], (int) $partes[2])) {
      return null;
    }
    return sprintf('%04d-%02d-%02d', (int) $partes[2], (int) $partes[0], (int) $partes[1]);
  }

  private static function rifEnFila($fila)
  {
    foreach ($fila as $elemento) {
      $texto = strtoupper(trim($elemento['texto']));
      if ($elemento['x'] >= 420 && preg_match('/^[JVGEP]-?\d{7,12}$/', $texto)) {
        return preg_replace('/[^A-Z0-9]/', '', $texto);
      }
    }
    return null;
  }

  private static function esEncabezadoPdf($texto)
  {
    return preg_match('/^(Emisión|Número|Reng|Proveedor|Neto Bs|Neto \$|Artículo|ArtÍculo|Fecha|Obra:|Profit Plus)/iu', trim($texto)) === 1;
  }

  private static function leerLibroCompras($ruta, $reporte)
  {
    try {
      $lector = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($ruta);
      $lector->setReadDataOnly(true);
      $libroNombres = $lector->listWorksheetNames($ruta);
    } catch (\Exception $exception) {
      error_log('No se pudo abrir el libro de compras: ' . $exception->getMessage());
      throw new RuntimeException('No se pudo leer el libro Excel. Verifica que sea un archivo .xlsx válido.');
    }

    $inicio = new \DateTime($reporte['metadata']['desde']);
    $fin = new \DateTime($reporte['metadata']['hasta']);
    $hojas = array();
    foreach ($libroNombres as $nombre) {
      if (!preg_match('/^C\s+(\d{2})-(\d{4})/', $nombre, $partes)) {
        continue;
      }
      $mesHoja = (int) $partes[1];
      $anioHoja = (int) $partes[2];
      $primerDia = new \DateTime(sprintf('%04d-%02d-01', $anioHoja, $mesHoja));
      $ultimoDia = clone $primerDia;
      $ultimoDia->modify('last day of this month');
      if ($primerDia <= $fin && $ultimoDia >= $inicio) {
        $hojas[] = $nombre;
      }
    }
    if (!$hojas) {
      throw new RuntimeException('El libro de compras no contiene hojas mensuales que correspondan al período del PDF.');
    }
    if (count($hojas) > 24) {
      throw new RuntimeException('El período seleccionado abarca demasiadas hojas del libro de compras.');
    }

    try {
      $lector->setLoadSheetsOnly($hojas);
      $lector->setReadFilter(new obra_gasto_libro_filtro());
      $libro = $lector->load($ruta);
    } catch (\Exception $exception) {
      error_log('No se pudieron cargar las hojas del libro de compras: ' . $exception->getMessage());
      throw new RuntimeException('No se pudieron procesar las hojas mensuales del libro de compras.');
    }

    $facturas = array();
    $columnas = array('C', 'D', 'E', 'F', 'G', 'K', 'L', 'M', 'O', 'P', 'R', 'S', 'U', 'V');
    foreach ($libro->getWorksheetIterator() as $hoja) {
      $ultimaFila = min(10000, max(0, $hoja->getHighestDataRow()));
      for ($fila = 12; $fila <= $ultimaFila; $fila++) {
        $valores = array();
        foreach ($columnas as $columna) {
          $celda = $hoja->getCell($columna . $fila);
          $valores[$columna] = $celda->getCalculatedValue();
        }
        $rif = self::normalizarRif((string) ($valores['D'] ?? ''));
        $fecha = self::fechaExcel($valores['C'] ?? null);
        $total = self::numero($valores['K'] ?? null);
        if ($rif === '' || $fecha === null || $total === null || $total <= 0) {
          continue;
        }
        if ($fecha < $reporte['metadata']['desde'] || $fecha > $reporte['metadata']['hasta']) {
          continue;
        }

        $facturas[] = array(
          'clave' => $hoja->getTitle() . ':' . $fila,
          'fecha' => $fecha,
          'rif_proveedor' => $rif,
          'proveedor' => trim((string) ($valores['E'] ?? '')),
          'numero_factura' => trim((string) ($valores['F'] ?? '')),
          'numero_control' => trim((string) ($valores['G'] ?? '')),
          'monto_total_bs' => $total,
          'monto_sin_credito_bs' => self::numero($valores['L'] ?? null) ?? 0,
          'base_importacion_bs' => self::numero($valores['M'] ?? null) ?? 0,
          'base_interna_bs' => self::numero($valores['P'] ?? null) ?? 0,
          'iva_importacion_bs' => self::numero($valores['O'] ?? null) ?? 0,
          'iva_interno_bs' => self::numero($valores['R'] ?? null) ?? 0,
          'fecha_retencion' => self::fechaExcel($valores['S'] ?? null),
          'retencion_iva_bs' => self::numero($valores['U'] ?? null) ?? 0,
          'comprobante_retencion' => trim((string) ($valores['V'] ?? ''))
        );
        if (count($facturas) > 10000) {
          throw new RuntimeException('El libro tiene demasiadas compras dentro del período del PDF.');
        }
      }
    }
    $libro->disconnectWorksheets();
    unset($libro);

    if (!$facturas) {
      throw new RuntimeException('No se encontraron facturas del período del reporte en las hojas mensuales del libro.');
    }
    return $facturas;
  }

  private static function fechaExcel($valor)
  {
    if ($valor instanceof \DateTimeInterface) {
      return $valor->format('Y-m-d');
    }
    if (is_numeric($valor) && (float) $valor > 20000 && (float) $valor < 80000) {
      return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $valor)->format('Y-m-d');
    }
    $texto = trim((string) $valor);
    foreach (array('!m/d/Y', '!d/m/Y', '!Y-m-d') as $formato) {
      $fecha = \DateTime::createFromFormat($formato, $texto);
      $errores = \DateTime::getLastErrors();
      if ($fecha && ($errores === false || ($errores['warning_count'] === 0 && $errores['error_count'] === 0))) {
        return $fecha->format('Y-m-d');
      }
    }
    return null;
  }

  private static function normalizarRif($rif)
  {
    return preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($rif)));
  }

  private static function numero($valor)
  {
    if (is_numeric($valor)) {
      return (float) $valor;
    }
    $valor = trim((string) $valor);
    if ($valor === '' || $valor === '-') {
      return null;
    }
    $valor = str_replace(array(' ', '$', 'Bs.'), '', $valor);
    if (strpos($valor, ',') !== false && strpos($valor, '.') !== false) {
      $valor = str_replace(',', '', $valor);
    } elseif (strpos($valor, ',') !== false) {
      $valor = str_replace(',', '.', $valor);
    }
    return is_numeric($valor) ? (float) $valor : null;
  }

  private static function cruzar($compras, $facturas)
  {
    $porRifFecha = array();
    foreach ($facturas as $factura) {
      $porRifFecha[$factura['rif_proveedor'] . '|' . $factura['fecha']][] = $factura;
      if ($factura['fecha_retencion'] !== null) {
        $porRifFecha[$factura['rif_proveedor'] . '|' . $factura['fecha_retencion']][] = $factura;
      }
    }

    $usadas = array();
    foreach ($compras as &$compra) {
      $candidatas = $porRifFecha[$compra['rif_proveedor'] . '|' . $compra['fecha']] ?? array();
      $candidatasUnicas = array();
      foreach ($candidatas as $candidata) {
        $candidatasUnicas[$candidata['clave']] = $candidata;
      }
      $coincidencias = array();
      foreach ($candidatasUnicas as $candidata) {
        $netoEsperado = $candidata['monto_total_bs'] - $candidata['retencion_iva_bs'];
        $tolerancia = max(0.03, $candidata['monto_total_bs'] * 0.000001);
        $montoCoincide = abs($compra['monto_neto_pdf_bs'] - $netoEsperado) <= $tolerancia ||
          abs($compra['monto_neto_pdf_bs'] - $candidata['monto_total_bs']) <= $tolerancia;
        if ($montoCoincide) {
          $coincidencias[] = $candidata;
        }
      }

      if (count($coincidencias) === 1 && !isset($usadas[$coincidencias[0]['clave']])) {
        $seleccionada = $coincidencias[0];
        $estado = $seleccionada['monto_sin_credito_bs'] > 0 && $seleccionada['base_interna_bs'] + $seleccionada['base_importacion_bs'] > 0
          ? 'mixto'
          : ($seleccionada['monto_sin_credito_bs'] > 0 ? 'sin_credito' : 'con_credito');
        $compra['estado_libro'] = $estado;
        $compra['coincidencia'] = 'exacta';
        $compra['factura_libro'] = $seleccionada;
        $usadas[$seleccionada['clave']] = true;
      } else {
        $reutilizada = count($coincidencias) === 1 && isset($usadas[$coincidencias[0]['clave']]);
        $compra['estado_libro'] = count($coincidencias) > 1 || $reutilizada ? 'ambiguo' : 'sin_coincidencia';
        $compra['coincidencia'] = 'pendiente';
        $compra['factura_libro'] = null;
        $compra['candidatas_libro'] = array_values($coincidencias);
      }
      $compra['monto_bruto_sugerido_bs'] = $compra['factura_libro'] !== null
        ? $compra['factura_libro']['monto_total_bs']
        : $compra['monto_neto_pdf_bs'];
      $compra['origen_monto_bruto'] = $compra['factura_libro'] !== null
        ? 'libro de compras'
        : 'Neto del PDF (sin coincidencia en el libro)';
      if ($compra['factura_libro'] === null) {
        $compra['fiscal_sugerido'] = '0';
      } else {
        $compra['fiscal_sugerido'] = '1';
      }
      $compra['clave_regla'] = $compra['descripcion'] !== ''
        ? $compra['descripcion']
        : $compra['categoria_reporte'];
    }
    unset($compra);
    return $compras;
  }
}
