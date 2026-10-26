(function () {
  var fechaInput = document.getElementById('fecha_deduccion');
  var porcentajeInput = document.getElementById('porcentaje_deduccion');
  var montoBsInput = document.getElementById('monto_deduccion_bs');
  var tasaInput = document.getElementById('tasa_bcv_deduccion');
  var reconversionInput = document.getElementById('reconversion_deduccion');
  var estado = document.getElementById('deduccion_calculo_estado');
  var selectTipo = document.getElementById('tipo_deduccion');

  if (!fechaInput || !porcentajeInput || !montoBsInput || !tasaInput || !reconversionInput || !estado) {
    return;
  }

  var solicitud = null;
  var tasaActual = null;

  // Reglas y fórmulas completas alineadas con el seguimiento de costos de obras
  var reglasDeducciones = {
    'ISLR': { porcentaje: '2.0000', formula: 'Base imponible × 2%' },
    'RETENCION FISCAL': { porcentaje: '0.1000', formula: '(Base - Anticipo 50% - Anticipo 20%) × 1/1000' },
    'TIMBRE FISCAL 50%': { porcentaje: '0.1000', formula: 'Anticipo 50% × 1/1000' },
    'TIMBRE FISCAL 20%': { porcentaje: '0.1000', formula: 'Anticipo 20% × 1/1000' },
    'CRS': { porcentaje: '3.0000', formula: 'Base imponible × 3%' },
    'PATENTE': { porcentaje: '2.0000', formula: 'Base imponible × 2%' },
    'ASEO': { porcentaje: '0.0000', formula: 'Monto fijo de tasa municipal en divisas a Tasa BCV' },
    'HT': { porcentaje: '0.1600', formula: 'Patente municipal × 7,5% (equivale al 0,16% de la Base)' },
    'FONACIT': { porcentaje: '0.5000', formula: 'Base imponible × 0,5%' },
    'ANTICIPO ISLR': { porcentaje: '1.0000', formula: 'Base imponible × 1%' },
    'VALLA DE OBRA': { porcentaje: '0.0000', formula: 'Derecho fijo municipal en divisas a Tasa BCV' },
    'C.I.V': { porcentaje: '0.0000', formula: 'Arancel de visado y certificación C.I.V. a Tasa BCV' },
    'FIANZA DE ANT 50%': { porcentaje: '1.5000', formula: 'Mayor entre Prima Mínima (200$) o 1.5% afianzado + Notaría (182$)' },
    'FIANZA DE ANT 20%': { porcentaje: '1.5000', formula: 'Mayor entre Prima Mínima (200$) o 1.5% afianzado + Notaría (182$)' }
  };

  function calcularDeduccion() {
    var totalBs = parseFloat(montoBsInput.dataset.totalBs || '0');
    var pct = parseFloat((porcentajeInput.value || '0').replace(',', '.'));

    if (porcentajeInput.value.trim() === '' || isNaN(pct) || totalBs <= 0) {
      montoBsInput.value = '0,00';
      reconversionInput.value = '';
      return;
    }

    var montoCalculadoBs = totalBs * (pct / 100);
    montoBsInput.value = montoCalculadoBs.toFixed(2).replace('.', ',');

    if (tasaActual === null) {
      reconversionInput.value = '';
      return;
    }

    var resultadoUsd = montoCalculadoBs / tasaActual;
    reconversionInput.value = Number.isFinite(resultadoUsd) ? resultadoUsd.toFixed(8).replace('.', ',') : '';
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

    if (!fecha) {
      estado.textContent = 'Selecciona la fecha de la deducción para consultar la tasa BCV.';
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
        estado.textContent = 'Tasa BCV consultada. Monto y reconversión calculados automáticamente.';
        calcularDeduccion();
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

  // Evento para autocompletar la fórmula y porcentaje sugerido al cambiar de tipo
  if (selectTipo) {
    selectTipo.addEventListener('change', function () {
      var opcionTexto = selectTipo.options[selectTipo.selectedIndex].text.toUpperCase();
      var encontrada = false;

      for (var clave in reglasDeducciones) {
        if (opcionTexto.indexOf(clave) !== -1) {
          var regla = reglasDeducciones[clave];
          porcentajeInput.value = regla.porcentaje.replace('.', ',');
          estado.innerHTML = '<strong>Fórmula sugerida:</strong> ' + regla.formula;
          encontrada = true;
          break;
        }
      }

      if (!encontrada) {
        estado.textContent = 'Ingresa un porcentaje sobre la base asociada.';
      }

      calcularDeduccion();
    });
  }

  fechaInput.addEventListener('change', consultarTasa);
  porcentajeInput.addEventListener('input', calcularDeduccion);

  if (fechaInput.value) {
    consultarTasa();
  }
})();