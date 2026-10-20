(function () {
  var fechaInput = document.getElementById('fecha_gasto');
  var montoBsInput = document.getElementById('monto_bruto_bs');
  var montoUsdInput = document.getElementById('monto_bruto_dolares');
  var estado = document.getElementById('gasto_tasa_estado');

  if (!fechaInput || !montoBsInput || !montoUsdInput || !estado) {
    return;
  }

  var temporizador = null;
  var solicitud = null;
  var tasaFecha = '';
  var tasaActual = null;

  function filtrarMonto() {
    var valor = montoBsInput.value.replace(/[^\d,]/g, '');
    var separador = valor.indexOf(',');

    if (separador !== -1) {
      var enteros = valor.slice(0, separador).replace(/,/g, '').slice(0, 13);
      var decimales = valor.slice(separador + 1).replace(/,/g, '').slice(0, 2);
      valor = enteros + ',' + decimales;
    } else {
      valor = valor.slice(0, 13);
    }
    montoBsInput.value = valor;
  }

  function limpiarTasa() {
    if (temporizador !== null) {
      window.clearTimeout(temporizador);
      temporizador = null;
    }
    if (solicitud) {
      solicitud.abort();
      solicitud = null;
    }
    tasaFecha = '';
    tasaActual = null;
    montoUsdInput.value = '';
  }

  function actualizarConversion() {
    var fecha = fechaInput.value;
    var monto = montoBsInput.value.trim();

    if (!fecha || !monto) {
      limpiarTasa();
      estado.textContent = fecha
        ? 'Escribe el monto en bolívares para consultar la tasa oficial BCV.'
        : 'Selecciona la fecha del gasto para habilitar el monto en bolívares.';
      return;
    }

    if (tasaFecha === fecha && tasaActual !== null) {
      calcularDolares(monto, tasaActual);
      return;
    }

    if (temporizador !== null) {
      window.clearTimeout(temporizador);
    }
    if (solicitud) {
      solicitud.abort();
    }

    estado.textContent = 'Consultando la tasa oficial BCV...';
    temporizador = window.setTimeout(function () {
      solicitud = new AbortController();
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
          tasaFecha = fecha;
          tasaActual = tasa;
          calcularDolares(montoBsInput.value.trim(), tasa);
        })
        .catch(function (error) {
          if (error.name !== 'AbortError') {
            limpiarTasa();
            estado.textContent = 'No se encontró la tasa oficial BCV para esa fecha. Verifica la fecha e inténtalo nuevamente.';
          }
        });
    }, 250);
  }

  function calcularDolares(monto, tasa) {
    var montoNumerico = Number(monto.replace(',', '.'));
    var resultado = montoNumerico / tasa;
    montoUsdInput.value = Number.isFinite(resultado) ? resultado.toFixed(8).replace('.', ',') : '';
    estado.textContent = 'Conversión calculada con la tasa oficial BCV de la fecha seleccionada.';
  }

  fechaInput.addEventListener('change', function () {
    limpiarTasa();
    montoBsInput.disabled = fechaInput.value === '';
    actualizarConversion();
  });

  montoBsInput.addEventListener('input', function () {
    filtrarMonto();
    actualizarConversion();
  });

  montoBsInput.disabled = fechaInput.value === '';
  if (montoBsInput.value !== '') {
    filtrarMonto();
    actualizarConversion();
  }
})();
