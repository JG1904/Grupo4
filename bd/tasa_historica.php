<?php

function consultar_tasa_bcv_historica($fecha)
{
  $fechaValida = is_string($fecha) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) === 1;
  if ($fechaValida) {
    $fechaParseada = DateTime::createFromFormat('!Y-m-d', $fecha);
    $fechaValida = $fechaParseada && $fechaParseada->format('Y-m-d') === $fecha;
  }

  if (!$fechaValida) {
    return array('ok' => false, 'error' => 'invalid_date');
  }

  $fechaApi = str_replace('-', '/', $fecha);
  $url = 'https://ve.dolarapi.com/v1/historicos/dolares/oficial/' . $fechaApi;
  $curl = curl_init($url);
  if ($curl === false) {
    error_log('No se pudo iniciar la consulta de la tasa BCV histórica.');
    return array('ok' => false, 'error' => 'unavailable');
  }

  curl_setopt_array($curl, array(
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 12,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_HTTPHEADER => array('Accept: application/json')
  ));

  $response = curl_exec($curl);
  $httpStatus = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
  $curlError = curl_error($curl);
  curl_close($curl);

  if ($response === false || $httpStatus !== 200) {
    error_log('Falló la consulta de la tasa BCV histórica. HTTP ' . $httpStatus . ($curlError !== '' ? ': ' . $curlError : ''));
    return array('ok' => false, 'error' => 'unavailable');
  }

  $data = json_decode($response, true);
  if (!is_array($data) ||
      !isset($data['fuente'], $data['fecha'], $data['promedio']) ||
      $data['fuente'] !== 'oficial' ||
      $data['fecha'] !== $fecha ||
      !is_numeric($data['promedio']) ||
      (float) $data['promedio'] <= 0) {
    error_log('La respuesta de tasa BCV histórica no contiene datos válidos para ' . $fecha . '.');
    return array('ok' => false, 'error' => 'unavailable');
  }

  return array('ok' => true, 'tasa' => (string) $data['promedio']);
}

function consultar_tasas_bcv_historicas($fechas)
{
  if (!is_array($fechas)) {
    return array('ok' => false, 'error' => 'invalid_dates');
  }

  $fechasUnicas = array_values(array_unique($fechas));
  foreach ($fechasUnicas as $fecha) {
    $fechaValida = is_string($fecha) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) === 1;
    if ($fechaValida) {
      $fechaParseada = DateTime::createFromFormat('!Y-m-d', $fecha);
      $fechaValida = $fechaParseada && $fechaParseada->format('Y-m-d') === $fecha;
    }
    if (!$fechaValida) {
      return array('ok' => false, 'error' => 'invalid_date');
    }
  }

  $tasas = array();
  foreach (array_chunk($fechasUnicas, 12) as $grupoFechas) {
    $multi = curl_multi_init();
    if ($multi === false) {
      error_log('No se pudo iniciar la consulta paralela de tasas BCV históricas.');
      return array('ok' => false, 'error' => 'unavailable');
    }

    $solicitudes = array();
    foreach ($grupoFechas as $fecha) {
      $url = 'https://ve.dolarapi.com/v1/historicos/dolares/oficial/' . str_replace('-', '/', $fecha);
      $curl = curl_init($url);
      if ($curl === false) {
        error_log('No se pudo iniciar una solicitud de tasa BCV histórica.');
        foreach ($solicitudes as $solicitud) {
          curl_multi_remove_handle($multi, $solicitud['curl']);
          curl_close($solicitud['curl']);
        }
        curl_multi_close($multi);
        return array('ok' => false, 'error' => 'unavailable');
      }
      curl_setopt_array($curl, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => array('Accept: application/json')
      ));
      $estadoAgregar = curl_multi_add_handle($multi, $curl);
      if ($estadoAgregar !== CURLM_OK) {
        error_log('No se pudo agregar una solicitud a la consulta paralela de tasas BCV.');
        curl_close($curl);
        foreach ($solicitudes as $solicitud) {
          curl_multi_remove_handle($multi, $solicitud['curl']);
          curl_close($solicitud['curl']);
        }
        curl_multi_close($multi);
        return array('ok' => false, 'error' => 'unavailable');
      }
      $solicitudes[] = array('fecha' => $fecha, 'curl' => $curl);
    }

    do {
      do {
        $estadoMulti = curl_multi_exec($multi, $solicitudesActivas);
      } while ($estadoMulti === CURLM_CALL_MULTI_PERFORM);
      if ($estadoMulti !== CURLM_OK) {
        error_log('Falló la consulta paralela de tasas BCV históricas: ' . $estadoMulti);
        break;
      }
      if ($solicitudesActivas > 0 && curl_multi_select($multi, 1.0) === -1) {
        usleep(100000);
      }
    } while ($solicitudesActivas > 0);

    if ($estadoMulti !== CURLM_OK) {
      foreach ($solicitudes as $solicitud) {
        curl_multi_remove_handle($multi, $solicitud['curl']);
        curl_close($solicitud['curl']);
      }
      curl_multi_close($multi);
      return array('ok' => false, 'error' => 'unavailable');
    }

    $tasasGrupo = array();
    $errorTasa = false;
    foreach ($solicitudes as $solicitud) {
      $curl = $solicitud['curl'];
      $fecha = $solicitud['fecha'];
      $response = curl_multi_getcontent($curl);
      $httpStatus = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
      $curlError = curl_error($curl);
      $data = json_decode((string) $response, true);
      if ($response === false || $httpStatus !== 200 ||
          !is_array($data) || !isset($data['fuente'], $data['fecha'], $data['promedio']) ||
          $data['fuente'] !== 'oficial' || $data['fecha'] !== $fecha ||
          !is_numeric($data['promedio']) || (float) $data['promedio'] <= 0) {
        error_log('Falló la consulta de tasa BCV histórica para ' . $fecha . '. HTTP ' . $httpStatus . ($curlError !== '' ? ': ' . $curlError : ''));
        $errorTasa = true;
        break;
      }
      $tasasGrupo[$fecha] = (string) $data['promedio'];
    }
    foreach ($solicitudes as $solicitud) {
      curl_multi_remove_handle($multi, $solicitud['curl']);
      curl_close($solicitud['curl']);
    }
    curl_multi_close($multi);
    if ($errorTasa) {
      return array('ok' => false, 'error' => 'unavailable');
    }
    $tasas = array_merge($tasas, $tasasGrupo);
  }

  return array('ok' => true, 'tasas' => $tasas);
}
