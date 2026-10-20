(function () {
  var ingresoSelect = document.getElementById('deduccion_ingreso_id');
  var porcentajeInput = document.getElementById('porcentaje_deduccion');
  var montoDivisaInput = document.getElementById('monto_deduccion_divisa');
  var montoBsInput = document.getElementById('monto_deduccion_bs');
  var estado = document.getElementById('deduccion_calculo_estado');
  var form = porcentajeInput ? porcentajeInput.form : null;

  if (!form || !ingresoSelect || !porcentajeInput || !montoDivisaInput || !montoBsInput || !estado) {
    return;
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
    var ingreso = ingresoSelect.options[ingresoSelect.selectedIndex];
    var montoIngresoBs = ingreso ? Number(ingreso.getAttribute('data-monto-bs')) : NaN;
    var tasa = ingreso ? Number(ingreso.getAttribute('data-tasa')) : NaN;
    var montoBs = NaN;

    if (!ingresoSelect.value || !Number.isFinite(montoIngresoBs) || !Number.isFinite(tasa) || tasa <= 0) {
      montoBsInput.value = '';
      estado.textContent = 'Selecciona un ingreso y proporciona el porcentaje o el monto en divisa.';
      return false;
    }

    if (porcentajeInput.value.trim() !== '') {
      var porcentaje = Number(porcentajeInput.value.replace(',', '.'));
      if (!Number.isFinite(porcentaje) || porcentaje < 0 || porcentaje > 100) {
        montoBsInput.value = '';
        estado.textContent = 'El porcentaje debe estar entre 0 y 100.';
        return false;
      }
      montoBs = montoIngresoBs * porcentaje / 100;
    } else if (montoDivisaInput.value.trim() !== '') {
      var montoDivisa = Number(montoDivisaInput.value.replace(',', '.'));
      var maximoDivisa = montoIngresoBs / tasa;
      if (!Number.isFinite(montoDivisa) || montoDivisa < 0 || montoDivisa > maximoDivisa) {
        montoBsInput.value = '';
        estado.textContent = 'El monto en divisa no puede superar el monto del ingreso.';
        return false;
      }
      montoBs = montoDivisa * tasa;
    } else {
      montoBsInput.value = '';
      estado.textContent = 'Ingresa un porcentaje o un monto en divisa; el otro campo se mantendrá vacío.';
      return false;
    }

    montoBsInput.value = Number.isFinite(montoBs) ? montoBs.toFixed(2).replace('.', ',') : '';
    estado.textContent = 'Monto deducido en bolívares calculado automáticamente.';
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

  ingresoSelect.addEventListener('change', calcularMontoBs);
  form.addEventListener('submit', function (event) {
    var tienePorcentaje = porcentajeInput.value.trim() !== '';
    var tieneDivisa = montoDivisaInput.value.trim() !== '';
    if (tienePorcentaje === tieneDivisa || !calcularMontoBs()) {
      event.preventDefault();
      estado.textContent = 'Ingresa solamente el porcentaje o el monto en divisa y verifica el valor.';
    }
  });

  calcularMontoBs();
})();
