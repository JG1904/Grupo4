(function () {
  var fechaInput = document.getElementById('fecha_deduccion');
  var porcentajeInput = document.getElementById('porcentaje_deduccion');
  var divisaInput = document.getElementById('divisa_deduccion');
  var montoBsInput = document.getElementById('monto_deduccion_bs');
  var tasaInput = document.getElementById('tasa_bcv_deduccion');
  var reconversionInput = document.getElementById('reconversion_deduccion');
  var estado = document.getElementById('deduccion_calculo_estado');
  var selectTipo = document.getElementById('tipo_deduccion');

  if (!fechaInput || !porcentajeInput || !divisaInput || !montoBsInput || !tasaInput || !reconversionInput || !estado) {
    return;
  }

  var solicitud = null;
  var tasaActual = null;

  var reglasDeducciones = {
    'ISLR': { porcentaje: '2.0000', formula: 'Base imponible × 2%', tipoCalculo: 'porcentaje' },
    'RETENCION FISCAL': { porcentaje: '0.1000', formula: '(Base - Anticipo 50% - Anticipo 20%) × 1/1000', tipoCalculo: 'porcentaje' },
    'TIMBRE FISCAL 50%': { porcentaje: '0.1000', formula: 'Anticipo 50% × 1/1000', tipoCalculo: 'porcentaje' },
    'TIMBRE FISCAL 20%': { porcentaje: '0.1000', formula: 'Anticipo 20% × 1/1000', tipoCalculo: 'porcentaje' },
    'CRS': { porcentaje: '3.0000', formula: 'Base imponible × 3%', tipoCalculo: 'porcentaje' },
    'PATENTE': { porcentaje: '2.0000', formula: 'Base imponible × 2%', tipoCalculo: 'porcentaje' },
    'ASEO': { porcentaje: '24.0000', formula: 'Base imponible × 24%', tipoCalculo: 'porcentaje' },
    'HT': { porcentaje: '7.5000', formula: 'Patente municipal × 7,5%', tipoCalculo: 'porcentaje' },
    'FONACIT': { porcentaje: '0.5000', formula: 'Base imponible × 0,5%', tipoCalculo: 'porcentaje' },
    'ANTICIPO ISLR': { porcentaje: '1.0000', formula: 'Base imponible × 1%', tipoCalculo: 'porcentaje' },
    'VALLA DE OBRA': { porcentaje: '0.0000', formula: 'Monto fijo predeterminado de 320 USD a Tasa BCV', tipoCalculo: 'fijo_usd', valorUsd: 320 },
    'CIV': { porcentaje: '0.0000', formula: '1% del monto de la obra en USD (Mínimo 50 USD, editable)', tipoCalculo: 'civ_dinamico' },
    'FIANZA DE ANT 50%': { porcentaje: '0.0000', formula: '=SI((Anticipo 50% × 1,5%) > 200; ...; 200) + 182 USD (Editable)', tipoCalculo: 'fianza_50' },
    'FIANZA DE ANT 20%': { porcentaje: '0.0000', formula: '=SI((Anticipo 20% × 1,5%) > 200; ...; 200) + 182 USD (Editable)', tipoCalculo: 'fianza_20' }
  };

  function calcularDeduccion() {
    var totalBs = parseFloat(montoBsInput.dataset.totalBs || '0');
    var formEl = selectTipo ? selectTipo.closest('form') : null;
    var ant50Bs = parsefloat(formEl ? formEl.dataset.anticipo50Bs || '0' : '0');
    var ant20Bs = parsefloat(formEl ? formEl.dataset.anticipo20Bs || '0' : '0');

    var opcionTexto = selectTipo && selectTipo.selectedIndex >= 0 ? selectTipo.options[selectTipo.selectedIndex].text.toUpperCase() : '';
    
    var reglaActiva = null;
    for (var clave in reglasDeducciones) {
      if (opcionTexto.indexOf(clave) !== -1) {
        reglaActiva = reglasDeducciones[clave];
        break;
      }
    }

    if (reglaActiva && reglaActiva.tipoCalculo === 'fijo_usd') {
      porcentajeInput.value = '';
      porcentajeInput.disabled = true;
      divisaInput.disabled = false;
      
      if (tasaActual === null || tasaActual <= 0) {
        montoBsInput.value = '0,00';
        reconversionInput.value = reglaActiva.valorUsd.toFixed(8).replace('.', ',');
        estado.textContent = 'Selecciona una fecha válida para calcular los 320 USD a Tasa BCV.';
        return;
      }
      var montoCalculadoBs = reglaActiva.valorUsd * tasaActual;
      montoBsInput.value = montoCalculadoBs.toFixed(2).replace('.', ',');
      reconversionInput.value = reglaActiva.valorUsd.toFixed(8).replace('.', ',');
      return;
    }

    if (reglaActiva && reglaActiva.tipoCalculo === 'civ_dinamico') {
      porcentajeInput.value = '';
      porcentajeInput.disabled = true;
      divisaInput.disabled = false;

      if (tasaActual === null || tasaActual <= 0) {
        estado.textContent = 'Selecciona la fecha de la deducción para calcular el arancel del C.I.V. a Tasa BCV.';
        return;
      }

      var valDivisa = parseFloat((divisaInput.value || '0').replace(',', '.'));
      if (isNaN(valDivisa) || valDivisa <= 0) {
        var montoObraUsd = totalBs / tasaActual;
        var unPorcientoUsd = montoObraUsd * 0.01;
        valDivisa = unPorcientoUsd > 50 ? unPorcientoUsd : 50;
        divisaInput.value = valDivisa.toFixed(2).replace('.', ',');
      }

      var montoCalculadoBs = valDivisa * tasaActual;
      montoBsInput.value = montoCalculadoBs.toFixed(2).replace('.', ',');
      reconversionInput.value = valDivisa.toFixed(8).replace('.', ',');
      return;
    }

    if (reglaActiva && (reglaActiva.tipoCalculo === 'fianza_50' || reglaActiva.tipoCalculo === 'fianza_20')){
      porcentajeInput.value = '';
      porcentajeInput.disabled = true;
      divisaInput.disabled = false;

      if (tasaActual === null || tasaActual <= 0){
        estado.textContent = 'Selecciona una fecha válida para calcular la fianza según la tasa BCV';
        return;
      }
      
      var anticipoBs = (reglaActiva.tipoCalculo === 'fianza_50') ? ant50Bs: ant20Bs;
      var anticipoUsd = tasaActual > 0 ? anticipoBs / tasaActual : 0;

      var valDivisa = parsefloat((divisaInput.value || '0').replace(',','.'));

      if (isNaN(valDivisa) || valDivisa <= 0) {
        var baseCalculo = anticipoUsd * (1.5/100);
        var prima = baseCalculo > 200 ? baseCalculo : 200;
        valDivisa = prima + 182;
        divisaInput.value = valDivisa.toFixed(2).replace(',','.');
      }

      var montoCalculadoBs = valDivisa * tasaActual;
      montoBsInput.value = montoCalculadoBs.toFixed(2).replace(',','.');
      reconversionInput.value = valDivisa.toFixed(8).replace(',','.');
      return;
    }

    porcentajeInput.disabled = false;
    divisaInput.disabled = false;
    var valPct = parseFloat((porcentajeInput.value || '0').replace(',', '.'));

    if (porcentajeInput.value.trim() === '' || isNaN(valPct) || totalBs <= 0) {
      montoBsInput.value = '0,00';
      reconversionInput.value = '';
      return;
    }

    var montoCalculadoBs = totalBs * (valPct / 100);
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

  if (selectTipo) {
    selectTipo.addEventListener('change', function () {
      var opcionTexto = selectTipo.options[selectTipo.selectedIndex].text.toUpperCase();
      var encontrada = false;

      porcentajeInput.value = '';
      divisaInput.value = '';
      porcentajeInput.disabled = false;
      divisaInput.disabled = false;

      for (var clave in reglasDeducciones) {
        if (opcionTexto.indexOf(clave) !== -1) {
          var regla = reglasDeducciones[clave];
          if (regla.tipoCalculo === 'fijo_usd') {
            divisaInput.value = regla.valorUsd.toFixed(2).replace('.', ',');
          }
          estado.innerHTML = '<strong>Fórmula sugerida:</strong> ' + regla.formula;
          encontrada = true;
          break;
        }
      }

      if (!encontrada) {
        estado.textContent = 'Ingresa un porcentaje o un monto en divisas según corresponda.';
      }

      calcularDeduccion();
    });
  }

  fechaInput.addEventListener('change', consultarTasa);
  porcentajeInput.addEventListener('input', calcularDeduccion);
  divisaInput.addEventListener('input', calcularDeduccion);

  if (fechaInput.value) {
    consultarTasa();
  }
})();