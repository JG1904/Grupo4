function filtrarImporte(event) {
  var valor = event.target.value.replace(/[^\d,]/g, '');
  var separador = valor.indexOf(',');

  if (separador !== -1) {
    var enteros = valor.slice(0, separador).replace(/,/g, '').slice(0, 13);
    var decimales = valor.slice(separador + 1).replace(/,/g, '').slice(0, 2);
    valor = enteros + ',' + decimales;
  } else {
    valor = valor.slice(0, 13);
  }

  event.target.value = valor;
  actualizarReconversion();
}

function actualizarReconversion() {
  var montoGlobal = document.getElementById('monto_global');
  var tasa = document.getElementById('tasa');
  var reconversion = document.getElementById('reconversion');

  if (!montoGlobal || !tasa || !reconversion) {
    return;
  }

  if (montoGlobal.value === '' || tasa.value === '') {
    reconversion.value = '';
    return;
  }

  var resultado = Number(montoGlobal.value.replace(',', '.')) * Number(tasa.value.replace(',', '.'));
  reconversion.value = Number.isFinite(resultado) ? resultado.toFixed(2).replace('.', ',') : '';
}

var montoGlobalInput = document.getElementById('monto_global');
var tasaInput = document.getElementById('tasa');

if (montoGlobalInput && tasaInput) {
  montoGlobalInput.addEventListener('input', filtrarImporte);
  tasaInput.addEventListener('input', filtrarImporte);
  actualizarReconversion();
}

var fotoInput = document.getElementById('foto');
if (fotoInput) {
  fotoInput.addEventListener('change', function () {
    var preview = document.getElementById('foto-preview');
    if (!preview) {
      return;
    }

    if (this.files && this.files[0]) {
      preview.src = URL.createObjectURL(this.files[0]);
      preview.style.display = 'block';
    } else {
      var originalPhoto = preview.getAttribute('data-original-photo');
      if (originalPhoto) {
        preview.src = originalPhoto;
        preview.style.display = 'block';
      } else {
        preview.removeAttribute('src');
        preview.style.display = 'none';
      }
    }
  });
}
