<?php

require_once dirname(__DIR__) . '/vendor/autoload.php';

class obra_documentos
{
  const MAX_FILE_SIZE = 10485760;
  const MAX_ROWS = 250;

  public static function leer($modulo, $file)
  {
    if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['name'], $file['size']) ||
        $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) ||
        $file['size'] < 1 || $file['size'] > self::MAX_FILE_SIZE) {
      throw new RuntimeException('El archivo no se pudo cargar o supera el límite de 10 MB.');
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (in_array($modulo, array('admin_proyectado', 'utilidad_proyectado'), true)) {
      if (!in_array($extension, array('xls', 'xlsx'), true)) {
        throw new RuntimeException('Para esta sección debes seleccionar un archivo Excel (.xls o .xlsx).');
      }
      return self::leerExcel($modulo, $file['tmp_name']);
    }

    if (!in_array($modulo, array('materiales', 'equipos', 'mano_obra'), true) || $extension !== 'pdf') {
      throw new RuntimeException('Para esta sección debes seleccionar el archivo PDF correspondiente.');
    }

    return self::leerPdf($modulo, $file['tmp_name']);
  }

  private static function leerPdf($modulo, $ruta)
  {
    try {
      $documento = (new \Smalot\PdfParser\Parser())->parseFile($ruta);
    } catch (\Exception $exception) {
      error_log('No se pudo leer el PDF de ' . $modulo . ': ' . $exception->getMessage());
      throw new RuntimeException('No se pudo leer el PDF. Verifica que no esté dañado y vuelve a intentarlo.');
    }

    if (count($documento->getPages()) > 100) {
      throw new RuntimeException('El PDF supera el límite de 100 páginas.');
    }

    $separacionFilas = 14.56;
    $registros = array();
    foreach ($documento->getPages() as $pagina) {
      $elementos = array();
      foreach ($pagina->getDataTm() as $elemento) {
        if (!isset($elemento[0][4], $elemento[0][5]) || !is_string($elemento[1])) {
          continue;
        }
        $texto = trim($elemento[1]);
        if ($texto === '') {
          continue;
        }
        $elementos[] = array(
          'x' => (float) $elemento[0][4],
          'y' => (float) $elemento[0][5],
          'texto' => $texto
        );
      }

      foreach ($elementos as $elemento) {
        if ($elemento['x'] >= 300 || self::esImporte($elemento['texto'])) {
          continue;
        }

        $descripcion = trim($elemento['texto']);
        if ($descripcion === '' || self::esEncabezado($descripcion)) {
          continue;
        }

        $grupo = array();
        foreach ($elementos as $candidato) {
          if (abs($candidato['y'] - $elemento['y']) <= 1.2) {
            $grupo[] = $candidato;
          }
        }

        $cantidadPdf = array();
        if ($modulo === 'materiales') {
          foreach ($elementos as $candidato) {
            if ($candidato['x'] >= 50 && $candidato['x'] < 160 &&
                abs(($candidato['y'] - $elemento['y']) - $separacionFilas) <= 1.5) {
              $cantidadPdf = self::extraerImportes($candidato['texto']);
              break;
            }
          }
          if (!$cantidadPdf) {
            foreach ($grupo as $candidato) {
              if ($candidato['x'] >= 50 && $candidato['x'] < 160) {
                $cantidadPdf = self::extraerImportes($candidato['texto']);
                break;
              }
            }
          }
        } elseif ($modulo === 'mano_obra') {
          foreach ($elementos as $candidato) {
            if ($candidato['x'] >= 50 && $candidato['x'] < 160 &&
                abs(($candidato['y'] - $elemento['y']) - $separacionFilas) <= 1.5 &&
                self::esImporte($candidato['texto'])) {
              $cantidadPdf = self::extraerImportes($candidato['texto']);
              break;
            }
          }
        }

        $registro = self::crearRegistroPdf($modulo, $descripcion, $grupo, $cantidadPdf);
        if ($registro !== null) {
          $registros[] = $registro;
          if (count($registros) > self::MAX_ROWS) {
            throw new RuntimeException('El documento contiene demasiadas filas para una sola importación.');
          }
        }
      }
    }

    if (count($registros) === 0) {
      throw new RuntimeException('No se encontraron filas de datos en el PDF seleccionado.');
    }

    return $registros;
  }

private static function crearRegistroPdf($modulo, $descripcion, $grupo, $cantidadPdf)
  {
    $importes = array();
    $unidad = '';
    foreach ($grupo as $elemento) {
      $valores = self::extraerImportes($elemento['texto']);
      if ($modulo === 'materiales' && $elemento['x'] >= 500 && !$valores) {
        $unidad = $elemento['texto'];
        continue;
      }
      if (preg_match('/^[A-Za-z]*\d+[A-Za-z0-9-]*$/u', $elemento['texto']) === 1) {
        continue;
      }
      if ($elemento['x'] >= 500) {
        $importes = array_merge($importes, $valores);
      }
    }

    if ($modulo === 'materiales') {
      
      if (!$cantidadPdf) {
        $cantidadPdf = array(1); 
      }
      if (count($importes) < 1) {
        return null;
      }
      $costoProyectado = $importes[count($importes) - 1];
      return self::registroValido(array(
        'descripcion' => $descripcion,
        'cantidad' => self::decimal($cantidadPdf[0], 4),
        'unidad_texto' => $unidad !== '' ? $unidad : 'pza',
        'costo_proyectado' => self::decimal($costoProyectado, 2)
      ));
    }

    if ($modulo === 'equipos') {
      if (count($importes) < 3) {
        return null;
      }
      return self::registroValido(array(
        'descripcion' => $descripcion,
        'horas_estimadas' => self::decimal($importes[0], 2),
        'tarifa_hora' => self::decimal($importes[count($importes) - 1], 2)
      ));
    }

    if ($modulo === 'mano_obra') {
      if (!$cantidadPdf || $cantidadPdf[0] <= 0 || !$importes ||
          $importes[count($importes) - 1] <= 0) {
        return null;
      }
      return self::registroValido(array(
        'cargo' => $descripcion,
        'dias_estimados' => self::decimal($importes[0], 2),
        'costo_dia' => self::decimal($importes[count($importes) - 1], 2)
      ));
    }

    return null;
  }

  private static function leerExcel($modulo, $ruta)
  {
    try {
      $hojaCalculo = \PhpOffice\PhpSpreadsheet\IOFactory::load($ruta);
    } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception $exception) {
      error_log('No se pudo leer el Excel de ' . $modulo . ': ' . $exception->getMessage());
      throw new RuntimeException('No se pudo leer el Excel. Verifica que no esté dañado y vuelve a intentarlo.');
    }

    if ($hojaCalculo->getSheetCount() > 20) {
      throw new RuntimeException('El Excel supera el límite de 20 hojas.');
    }

    $concepto = $modulo === 'admin_proyectado' ? 'administracion' : 'utilidad';
    foreach ($hojaCalculo->getWorksheetIterator() as $hoja) {
      if ($hoja->getHighestDataRow() > 20000) {
        throw new RuntimeException('El Excel supera el límite de 20.000 filas por hoja.');
      }
      for ($fila = 1; $fila <= $hoja->getHighestDataRow(); $fila++) {
        $etiqueta = self::normalizarTexto((string) $hoja->getCell('A' . $fila)->getValue());
        if (strpos($etiqueta, $concepto) === false) {
          continue;
        }

        $celdaMonto = $hoja->getCell('D' . $fila);
        $monto = $celdaMonto->getValue();
        if (is_string($monto) && $celdaMonto->getOldCalculatedValue() !== null) {
          $monto = $celdaMonto->getOldCalculatedValue();
        }
        if (!is_numeric($monto) || (float) $monto < 0) {
          continue;
        }

        return array(self::registroValido(array(
          'costo_proyectado' => self::decimal((float) $monto, 2)
        )));
      }
    }

    throw new RuntimeException('No se encontró el monto de ' . $concepto . ' en el Excel.');
  }

  private static function extraerImportes($texto)
  {
    preg_match_all('/(?<![\pL\pN])\d{1,3}(?:\.\d{3})*(?:,\d{1,4})?(?![\pL\pN])|(?<![\pL\pN])\d+(?:,\d{1,4})?(?![\pL\pN])/u', $texto, $coincidencias);
    $importes = array();
    foreach ($coincidencias[0] as $coincidencia) {
      $normalizado = str_replace('.', '', $coincidencia);
      $normalizado = str_replace(',', '.', $normalizado);
      if (is_numeric($normalizado)) {
        $importes[] = (float) $normalizado;
      }
    }
    return $importes;
  }

  private static function esImporte($texto)
  {
    return preg_match('/^\d{1,3}(?:\.\d{3})*(?:,\d{1,4})?$|^\d+(?:,\d{1,4})?$/', trim($texto)) === 1;
  }

  private static function esEncabezado($texto)
  {
    $normalizado = self::normalizarTexto($texto);
    return in_array($normalizado, array('codigo', 'unidad', 'total costo directo', 'costo material', 'cantidad (dias)', 'descripcion'), true);
  }

  private static function normalizarTexto($texto)
  {
    $texto = function_exists('mb_strtolower') ? mb_strtolower($texto, 'UTF-8') : strtolower($texto);
    return strtr($texto, array('á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u'));
  }

  private static function decimal($valor, $decimales)
  {
    return number_format((float) $valor, $decimales, '.', '');
  }

  private static function registroValido($registro)
  {
    foreach ($registro as $clave => $valor) {
      if (is_string($valor)) {
        $registro[$clave] = trim($valor);
      }
    }
    return $registro;
  }
}
