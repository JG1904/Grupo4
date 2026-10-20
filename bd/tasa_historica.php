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
