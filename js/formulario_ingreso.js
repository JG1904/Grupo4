(function () {
  var fechaInput = document.getElementById('fecha_ingreso');
  var montoInput = document.getElementById('monto_bruto');
  var tasaInput = document.getElementById('tasa_bcv');
  var reconversionInput = document.getElementById('reconversion');
  var estado = document.getElementById('ingreso_tasa_estado');

  if (!fechaInput || !montoInput || !tasaInput || !reconversionInput || !estado) {
    return;
  }

  var solicitud = null;
  var tasaActual = null;

  function filtrarMonto() {
    var valor = montoInput.value.replace(/[^\d,]/g, '');
    var separador = valor.indexOf(',');

    if (separador !== -1) {
      var enteros = valor.slice(0, separador).replace(/,/g, '').slice(0, 13);
      var decimales = valor.slice(separador + 1).replace(/,/g, '').slice(0, 2);
      valor = enteros + ',' + decimales;
    } else {
      valor = valor.slice(0, 13);
    }
    montoInput.value = valor;
  }

  function calcularReconversion() {
    var monto = montoInput.value.trim();
    if (!monto || tasaActual === null) {
      reconversionInput.value = '';
      if (tasaActual !== null) {
        estado.textContent = 'Escribe el monto bruto en bolívares para calcular la reconversión.';
      }
      return;
    }

    var resultado = Number(monto.replace(',', '.')) / tasaActual;
    reconversionInput.value = Number.isFinite(resultado) ? resultado.toFixed(8).replace('.', ',') : '';
    estado.textContent = 'Tasa BCV consultada. Reconversión calculada automáticamente.';
  }

  function consultarTasa() {
    var fecha = fechaInput.value;
    if (solicitud) {
      solicitud.abort();
      solicitud = null;
    }
    tasaActual = null;
    tasaInput.value = '';
    reconversionInput.value = '';
    montoInput.disabled = fecha === '';

    if (!fecha) {
      estado.textContent = 'Selecciona la fecha del ingreso para habilitar el monto en bolívares.';
      return;
    }

    estado.textContent = 'Consultando la tasa oficial BCV...';
    solicitud = new AbortController();
    var solicitudActual = solicitud;
    var url = '../bd/tasa_gasto.php?fecha=' + encodeURIComponent(fecha);

    fetch(url, { headers: { Accept: 'application/json' }, signal: solicitud.signal })
      .then(function (respuesta) {
        return respuesta.json().then(function (datos) {
          if (!respuesta.ok) {
            throw new Error(datos.error || 'rate_unavailable');
          }
          return datos;
        });
      })
      .then(function (datos) {
        var tasa = Number(datos.tasa);
        if (!Number.isFinite(tasa) || tasa <= 0 || fechaInput.value !== fecha) {
          throw new Error('rate_unavailable');
        }
        tasaActual = tasa;
        tasaInput.value = tasa.toFixed(4).replace('.', ',');
        calcularReconversion();
      })
      .catch(function (error) {
        if (error.name !== 'AbortError' && solicitudActual === solicitud) {
          estado.textContent = 'No se encontró la tasa oficial BCV para esa fecha. Verifica la fecha e inténtalo nuevamente.';
          tasaInput.value = '';
          reconversionInput.value = '';
          tasaActual = null;
        }
      });
  }

  fechaInput.addEventListener('change', consultarTasa);
  montoInput.addEventListener('input', function () {
    filtrarMonto();
    calcularReconversion();
  });

  montoInput.disabled = fechaInput.value === '';
  if (fechaInput.value) {
    consultarTasa();
  }
})();
