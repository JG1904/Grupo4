(function () {
  var ingresosPrueba = {
    facturacion: {
      monto: document.getElementById('prueba_facturacion'),
      tasa: document.getElementById('prueba_facturacion_tasa')
    },
    anticipo50: {
      monto: document.getElementById('prueba_anticipo_50'),
      tasa: document.getElementById('prueba_anticipo_50_tasa')
    },
    anticipo20: {
      monto: document.getElementById('prueba_anticipo_20'),
      tasa: document.getElementById('prueba_anticipo_20_tasa')
    }
  };
  var numeroObrasPrueba = document.getElementById('prueba_numero_obras');
  var resultadosPrueba = document.getElementById('deducciones-prueba-resultados');
  var totalPruebaBs = document.getElementById('deducciones-prueba-total-bs');
  var totalPruebaUsd = document.getElementById('deducciones-prueba-total-usd');
  var estadoPrueba = document.getElementById('deducciones-prueba-estado');

  function inicializarVistaPrevia() {
    if (!resultadosPrueba || !totalPruebaBs || !totalPruebaUsd || !estadoPrueba ||
        !numeroObrasPrueba ||
        Object.keys(ingresosPrueba).some(function (clave) {
          return !ingresosPrueba[clave].monto || !ingresosPrueba[clave].tasa;
        })) {
      return;
    }

    var conceptosActivos = JSON.parse(resultadosPrueba.getAttribute('data-conceptos-activos') || '{}');
    var formato = new Intl.NumberFormat('es-VE', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    });

    function leerCampo(campo) {
      var texto = campo.value.trim();
      return texto === '' ? NaN : Number(texto);
    }

    function crearCampoPorcentaje(valorInicial) {
      var campo = document.createElement('input');
      campo.type = 'number';
      campo.min = '0';
      campo.max = '100';
      campo.step = '0.0001';
      campo.value = String(valorInicial);
      campo.className = 'form-control deduccion-prueba-porcentaje';
      campo.setAttribute('aria-label', 'Porcentaje de prueba');
      return campo;
    }

    function conceptoDisponible(clave) {
      return conceptosActivos[clave] === true;
    }

    function actualizarVistaPrevia() {
      var montoFactura = leerCampo(ingresosPrueba.facturacion.monto);
      var montoAnticipo50 = leerCampo(ingresosPrueba.anticipo50.monto);
      var montoAnticipo20 = leerCampo(ingresosPrueba.anticipo20.monto);
      var tasaFactura = leerCampo(ingresosPrueba.facturacion.tasa);
      var tasaAnticipo50 = leerCampo(ingresosPrueba.anticipo50.tasa);
      var tasaAnticipo20 = leerCampo(ingresosPrueba.anticipo20.tasa);
      var numeroObras = leerCampo(numeroObrasPrueba);
      var montos = [montoFactura, montoAnticipo50, montoAnticipo20];
      var tasas = [
        { monto: montoFactura, tasa: tasaFactura },
        { monto: montoAnticipo50, tasa: tasaAnticipo50 },
        { monto: montoAnticipo20, tasa: tasaAnticipo20 }
      ];

      if (montos.some(function (monto) { return !Number.isFinite(monto) || monto < 0; }) ||
          tasas.some(function (dato) { return dato.monto > 0 && (!Number.isFinite(dato.tasa) || dato.tasa <= 0); }) ||
          !Number.isInteger(numeroObras) || numeroObras < 1) {
        resultadosPrueba.innerHTML = '';
        var filaError = document.createElement('tr');
        var mensajeError = document.createElement('td');
        mensajeError.colSpan = 5;
        mensajeError.textContent = 'Verifica los montos, las tasas BCV de los ingresos activos y el número de obras.';
        filaError.appendChild(mensajeError);
        resultadosPrueba.appendChild(filaError);
        totalPruebaBs.textContent = '—';
        totalPruebaUsd.textContent = '—';
        estadoPrueba.textContent = 'Corrige los valores indicados para continuar con la simulación.';
        return;
      }
      estadoPrueba.textContent = '';

      var filas = [];
      if (montoFactura > 0) {
        var baseRetencionFiscal = montoFactura - montoAnticipo50 - montoAnticipo20;
        var patenteMunicipal = {
          concepto: 'patente',
          nombre: 'PATENTE MUNICIPAL',
          ingreso: 'Facturación',
          base: montoFactura,
          tasa: tasaFactura,
          porcentaje: crearCampoPorcentaje(2)
        };
        filas.push(
          { concepto: 'retencion_islr', nombre: 'RET. ISLR', ingreso: 'Facturación', base: montoFactura, tasa: tasaFactura, porcentaje: crearCampoPorcentaje(2) },
          { concepto: 'ret_fiscal', nombre: 'RET FISCAL 1000%', ingreso: 'Facturación menos anticipos 50% y 20%', base: baseRetencionFiscal, tasa: tasaFactura, porcentaje: crearCampoPorcentaje(0.1) },
          { concepto: 'imp_mnm', nombre: 'IMP MNM', ingreso: 'Facturación', base: null, tasa: null, porcentaje: null },
          { concepto: 'crs', nombre: 'CRS (EMICA)', ingreso: 'Facturación', base: montoFactura, tasa: tasaFactura, porcentaje: crearCampoPorcentaje(3) },
          patenteMunicipal,
          { concepto: 'aseo', nombre: 'ASEO MUNICIPAL', ingreso: 'Facturación', base: null, tasa: tasaFactura, fijoUsd: 1.1592 * 460 / numeroObras },
          { concepto: 'ht', dependeDe: 'patente', nombre: 'HT MUNICIPAL', ingreso: 'Patente municipal', baseReferencia: patenteMunicipal, tasa: tasaFactura, porcentaje: crearCampoPorcentaje(8) },
          { concepto: 'fonacit', nombre: 'FONACIT', ingreso: 'Facturación', base: montoFactura, tasa: tasaFactura, porcentaje: crearCampoPorcentaje(0.5) },
          { concepto: 'anticipo_islr', nombre: 'ANTICIPO ISLR', ingreso: 'Facturación', base: montoFactura, tasa: tasaFactura, porcentaje: crearCampoPorcentaje(1) },
          { concepto: 'valla', nombre: 'VALLA DE OBRA', ingreso: 'Facturación', base: null, tasa: tasaFactura, fijoUsd: 180 },
          { concepto: 'civ', nombre: 'C.I.V (CERTIFICACIÓN OBRA)', ingreso: 'Facturación', base: null, tasa: tasaFactura, fijoUsd: 82.3133 }
        );
      }
      if (montoAnticipo50 > 0) {
        filas.push(
          { concepto: 'timbre_fiscal', nombre: 'TIMBRE FISCAL 50%', ingreso: 'Anticipo 50%', base: montoAnticipo50, tasa: tasaAnticipo50, porcentaje: crearCampoPorcentaje(0.1) },
          { concepto: 'fianza_50', nombre: 'FIANZA DE ANT 50%', ingreso: 'Anticipo 50%', base: montoAnticipo50, tasa: tasaAnticipo50, porcentaje: crearCampoPorcentaje(1.5), fianza: true }
        );
      }
      if (montoAnticipo20 > 0) {
        filas.push(
          { concepto: 'timbre_fiscal', nombre: 'TIMBRE FISCAL 20%', ingreso: 'Anticipo 20%', base: montoAnticipo20, tasa: tasaAnticipo20, porcentaje: crearCampoPorcentaje(0.1) },
          { concepto: 'fianza_20', nombre: 'FIANZA DE ANT 20%', ingreso: 'Anticipo 20%', base: montoAnticipo20, tasa: tasaAnticipo20, porcentaje: crearCampoPorcentaje(1.5), fianza: true }
        );
      }
      filas = filas.filter(function (fila) {
        return conceptoDisponible(fila.concepto) &&
          (!fila.dependeDe || conceptoDisponible(fila.dependeDe));
      });
      var totalBs = 0;
      var totalUsd = 0;
      resultadosPrueba.innerHTML = '';

      if (filas.length === 0) {
        var filaVacia = document.createElement('tr');
        var mensajeVacio = document.createElement('td');
        mensajeVacio.colSpan = 5;
        mensajeVacio.textContent = montoFactura > 0 || montoAnticipo50 > 0 || montoAnticipo20 > 0
          ? 'Esta obra no tiene deducciones activas aplicables a los ingresos simulados.'
          : 'No hay facturación ni anticipos del 50% o 20%. Simula uno de esos ingresos para habilitar sus deducciones aplicables.';
        filaVacia.appendChild(mensajeVacio);
        resultadosPrueba.appendChild(filaVacia);
      }

      filas.forEach(function (fila) {
        var tr = document.createElement('tr');
        var nombreCelda = document.createElement('td');
        var baseCelda = document.createElement('td');
        nombreCelda.textContent = fila.nombre;
        baseCelda.textContent = fila.ingreso;
        tr.appendChild(nombreCelda);
        tr.appendChild(baseCelda);

        var porcentaje = document.createElement('td');
        var montoBs = document.createElement('td');
        var montoUsd = document.createElement('td');
        if (fila.porcentaje) {
          var celdaPorcentaje = document.createElement('div');
          celdaPorcentaje.className = 'input-group';
          celdaPorcentaje.appendChild(fila.porcentaje);
          var sufijoPorcentaje = document.createElement('span');
          sufijoPorcentaje.className = 'input-group-text';
          sufijoPorcentaje.textContent = '%';
          celdaPorcentaje.appendChild(sufijoPorcentaje);
          porcentaje.appendChild(celdaPorcentaje);
        } else {
          porcentaje.textContent = fila.base === null && !fila.fijoUsd ? 'Sin fórmula' : 'Fijo';
        }

        fila.actualizar = function () {
          var baseActual = fila.baseReferencia
            ? fila.baseReferencia.base * leerCampo(fila.baseReferencia.porcentaje) / 100
            : fila.base;
          baseCelda.textContent = fila.ingreso + (Number.isFinite(baseActual) ? ' · Base: ' + formato.format(baseActual) + ' Bs.' : '');
          fila.resultadoBs = null;
          fila.resultadoUsd = null;

          if (baseActual === null && !fila.fijoUsd) {
            montoBs.textContent = 'Pendiente';
            montoUsd.textContent = '—';
            return;
          }
          var porcentajeValor = fila.porcentaje ? leerCampo(fila.porcentaje) : null;
          if (fila.porcentaje && (!Number.isFinite(porcentajeValor) || porcentajeValor < 0 || porcentajeValor > 100)) {
            montoBs.textContent = 'Porcentaje inválido';
            montoUsd.textContent = '—';
            return;
          }
          var monto = fila.fijoUsd !== undefined
            ? fila.fijoUsd * fila.tasa
            : fila.fianza
              ? (Math.max((baseActual / fila.tasa) * porcentajeValor / 100, 200) + 182) * fila.tasa
              : baseActual * porcentajeValor / 100;
          if (!Number.isFinite(monto)) {
            montoBs.textContent = '—';
            montoUsd.textContent = '—';
            return;
          }
          var equivalenteUsd = monto / fila.tasa;
          montoBs.textContent = formato.format(monto);
          montoUsd.textContent = formato.format(equivalenteUsd);
          fila.resultadoBs = monto;
          fila.resultadoUsd = equivalenteUsd;
        };

        tr.appendChild(porcentaje);
        tr.appendChild(montoBs);
        tr.appendChild(montoUsd);
        resultadosPrueba.appendChild(tr);

        if (fila.porcentaje) {
          fila.porcentaje.addEventListener('input', actualizarTotales);
        }
      });

      actualizarTotales();

      function actualizarTotales() {
        totalBs = 0;
        totalUsd = 0;
        var porcentajesValidos = true;
        filas.forEach(function (fila) {
          fila.actualizar();
          if (fila.porcentaje) {
            var porcentajeValor = leerCampo(fila.porcentaje);
            if (!Number.isFinite(porcentajeValor) || porcentajeValor < 0 || porcentajeValor > 100) {
              porcentajesValidos = false;
            }
          }
          if (Number.isFinite(fila.resultadoBs) && Number.isFinite(fila.resultadoUsd)) {
            totalBs += fila.resultadoBs;
            totalUsd += fila.resultadoUsd;
          }
        });
        if (!porcentajesValidos) {
          totalPruebaBs.textContent = '—';
          totalPruebaUsd.textContent = '—';
          estadoPrueba.textContent = 'Hay porcentajes inválidos; usa valores entre 0 y 100.';
          return;
        }
        estadoPrueba.textContent = '';
        totalPruebaBs.textContent = formato.format(totalBs);
        totalPruebaUsd.textContent = formato.format(totalUsd);
      }
    }

    Object.keys(ingresosPrueba).forEach(function (clave) {
      ingresosPrueba[clave].monto.addEventListener('input', actualizarVistaPrevia);
      ingresosPrueba[clave].tasa.addEventListener('input', actualizarVistaPrevia);
    });
    numeroObrasPrueba.addEventListener('input', actualizarVistaPrevia);
    actualizarVistaPrevia();
  }

  inicializarVistaPrevia();

  var porcentajeInput = document.getElementById('porcentaje_deduccion');
  var montoDivisaInput = document.getElementById('monto_deduccion_divisa');
  var montoBsInput = document.getElementById('monto_deduccion_bs');
  var estado = document.getElementById('deduccion_calculo_estado');
  var tipoDeduccionInput = document.getElementById('tipo_deduccion');
  var form = porcentajeInput ? porcentajeInput.form : null;

  if (!form || !porcentajeInput || !montoDivisaInput || !montoBsInput || !estado || !tipoDeduccionInput) {
    return;
  }

  var totalBs = 0;
  var totalUsd = 0;

  function actualizarBaseSeleccionada() {
    var opcion = tipoDeduccionInput.options[tipoDeduccionInput.selectedIndex];
    totalBs = opcion ? Number(opcion.getAttribute('data-base-bs')) : NaN;
    totalUsd = opcion ? Number(opcion.getAttribute('data-base-usd')) : NaN;
  }

  function filtrarDecimal(input, digitosEnteros, digitosDecimales) {
    var valor = input.value.replace(/[^\d,]/g, '');
    var separador = valor.indexOf(',');
    if (separador !== -1) {
      var enteros = valor.slice(0, separador).replace(/,/g, '').slice(0, digitosEnteros);
      var decimales = valor.slice(separador + 1).replace(/,/g, '').slice(0, digitosDecimales);
      valor = enteros + ',' + decimales;
    } else {
      valor = valor.slice(0, digitosEnteros);
    }
    input.value = valor;
  }

  function calcularMontoBs() {
    var montoBs = NaN;
    var porcentajeTexto = porcentajeInput.value.trim();
    var montoDivisaTexto = montoDivisaInput.value.trim();

    if (!Number.isFinite(totalBs) || !Number.isFinite(totalUsd) || totalBs < 0 || totalUsd < 0) {
      montoBsInput.value = '';
      estado.textContent = 'No se pudo leer la base del ingreso asociado.';
      return false;
    }

    if (porcentajeTexto !== '') {
      var porcentaje = Number(porcentajeTexto.replace(',', '.'));
      if (!Number.isFinite(porcentaje) || porcentaje < 0 || porcentaje > 100) {
        montoBsInput.value = '';
        estado.textContent = 'El porcentaje debe estar entre 0 y 100.';
        return false;
      }
      montoBs = totalBs * porcentaje / 100;
    } else if (montoDivisaTexto !== '') {
      var montoDivisa = Number(montoDivisaTexto.replace(',', '.'));
      if (!Number.isFinite(montoDivisa) || montoDivisa < 0) {
        montoBsInput.value = '';
        estado.textContent = 'Ingresa un monto en divisa válido.';
        return false;
      }
      if (totalUsd === 0) {
        montoBsInput.value = '';
        estado.textContent = 'El equivalente en bolívares se calculará cuando la base asociada tenga ingresos.';
        return true;
      }
      montoBs = montoDivisa * totalBs / totalUsd;
    } else {
      montoBsInput.value = '';
      estado.textContent = 'Ingresa un porcentaje sobre la base asociada o un monto fijo en divisa.';
      return false;
    }

    montoBsInput.value = Number.isFinite(montoBs) ? montoBs.toFixed(2).replace('.', ',') : '';
    estado.textContent = 'Cálculo actualizado con la base del ingreso asociado.';
    return Number.isFinite(montoBs);
  }

  porcentajeInput.addEventListener('input', function () {
    filtrarDecimal(porcentajeInput, 3, 4);
    montoDivisaInput.value = '';
    calcularMontoBs();
  });

  montoDivisaInput.addEventListener('input', function () {
    filtrarDecimal(montoDivisaInput, 13, 8);
    porcentajeInput.value = '';
    calcularMontoBs();
  });

  tipoDeduccionInput.addEventListener('change', function () {
    actualizarBaseSeleccionada();
    calcularMontoBs();
  });

  form.addEventListener('submit', function (event) {
    var tienePorcentaje = porcentajeInput.value.trim() !== '';
    var tieneDivisa = montoDivisaInput.value.trim() !== '';
    if (tienePorcentaje === tieneDivisa || !calcularMontoBs()) {
      event.preventDefault();
      estado.textContent = 'Ingresa solo un porcentaje sobre la base asociada o un monto fijo en divisa y verifica el valor.';
    }
  });

  actualizarBaseSeleccionada();
  calcularMontoBs();
})();
