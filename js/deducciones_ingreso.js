document.addEventListener('DOMContentLoaded', function () {
  const selectTipo = document.getElementById('tipo_deduccion');
  const inputPorcentaje = document.getElementById('porcentaje_deduccion');
  const inputMontoDivisa = document.getElementById('monto_deduccion_divisa');
  const inputMontoBs = document.getElementById('monto_deduccion_bs');
  const ayudaEstado = document.getElementById('deduccion_calculo_estado');

  const reglasDeducciones = {
    'ISLR': { porcentaje: '2.0000', formula: 'Base imponible × 2%' },
    'RETENCION FISCAL': { porcentaje: '0.1000', formula: '(Base - Anticipo 50% - Anticipo 20%) × 1/1000' },
    'TIMBRE FISCAL 50%': { porcentaje: '0.1000', formula: 'Anticipo 50% × 1/1000' },
    'TIMBRE FISCAL 20%': { porcentaje: '0.1000', formula: 'Anticipo 20% × 1/1000' },
    'CRS': { porcentaje: '3.0000', formula: 'Base imponible × 3%' },
    'PATENTE': { porcentaje: '2.0000', formula: 'Base imponible × 2%' },
    'ASEO': { porcentaje: '24.0000', formula: 'Base imponible × 24%' },
    'HT': { porcentaje: '7.5000', formula: 'Patente municipal × 7,5%' },
    'FONACIT': { porcentaje: '0.5000', formula: 'Base imponible × 0,5%' },
    'ANTICIPO ISLR': { porcentaje: '1.0000', formula: 'Base imponible × 1/100' }
  };

  function calcularMontoEstimado() {
    if (!inputMontoBs) return;
    const totalBs = parseFloat(inputMontoBs.dataset.totalBs || '0');
    const pct = parseFloat((inputPorcentaje.value || '0').replace(',', '.'));

    if (inputPorcentaje.value.trim() !== '' && !isNaN(pct) && totalBs > 0) {
      const calculado = (totalBs * (pct / 100)).toFixed(2);
      inputMontoBs.value = new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2 }).format(calculado);
    } else if (inputMontoDivisa && inputMontoDivisa.value.trim() !== '') {
      inputMontoBs.value = 'Calculado según reconversión divisa';
    } else {
      inputMontoBs.value = '0,00';
    }
  }

  if (selectTipo) {
    selectTipo.addEventListener('change', function () {
      const opcionTexto = selectTipo.options[selectTipo.selectedIndex].text.toUpperCase();
      let encontrada = false;

      for (const clave in reglasDeducciones) {
        if (opcionTexto.includes(clave)) {
          const regla = reglasDeducciones[clave];
          inputPorcentaje.value = regla.porcentaje.replace('.', ',');
          if (ayudaEstado) {
            ayudaEstado.className = 'form-text text-info fw-bold mt-1';
            ayudaEstado.innerHTML = '<strong>Fórmula sugerida:</strong> ' + regla.formula;
          }
          encontrada = true;
          break;
        }
      }

      if (!encontrada && ayudaEstado) {
        ayudaEstado.className = 'form-text text-muted mt-1';
        ayudaEstado.textContent = 'Ingresa un porcentaje sobre la base o un monto fijo en divisa.';
      }

      calcularMontoEstimado();
    });
  }

  if (inputPorcentaje && inputMontoDivisa) {
    inputPorcentaje.addEventListener('input', function () {
      if (this.value.trim() !== '') {
        inputMontoDivisa.value = '';
      }
      calcularMontoEstimado();
    });

    inputMontoDivisa.addEventListener('input', function () {
      if (this.value.trim() !== '') {
        inputPorcentaje.value = '';
      }
      calcularMontoEstimado();
    });
  }
});