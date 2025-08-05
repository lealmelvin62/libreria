function actualizarTotal() {
  const cantidadInput = document.getElementById('cantidad');
  const precioSpan = document.getElementById('precio');
  const totalInput = document.getElementById('monto_total');

  if (cantidadInput && precioSpan && totalInput) {
    const cantidad = parseInt(cantidadInput.value) || 0;
    const precio = parseFloat(precioSpan.textContent.replace('$', '').replace(',', '.')) || 0;
    const total = cantidad * precio;
    totalInput.value = total.toFixed(2);
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const cantidadInput = document.getElementById('cantidad');
  if (cantidadInput) {
    cantidadInput.addEventListener('input', actualizarTotal);
  }

  actualizarTotal();
});