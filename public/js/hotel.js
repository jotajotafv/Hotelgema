document.addEventListener('DOMContentLoaded', () => {
  const menu = document.getElementById('menu-toggle');
  const closeMenu = () => {
    document.getElementById('sidebar')?.classList.remove('open');
    menu?.setAttribute('aria-expanded', 'false');
    menu?.focus();
  };
  document.getElementById('menu-close')?.addEventListener('click', closeMenu);
  menu?.addEventListener('click', () => {
    const open = document.getElementById('sidebar').classList.toggle('open');
    menu.setAttribute('aria-expanded', String(open));
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      closeMenu();
    }
  });
  document.querySelectorAll('[data-print]').forEach(b => b.addEventListener('click', () => window.print()));
  let pendingForm = null;
  const modalElement = document.getElementById('confirm-modal');
  const modal = modalElement && window.bootstrap ? new bootstrap.Modal(modalElement) : null;
  document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
    if (form.dataset.confirmed) return;
    if (!modal) { if (!window.confirm(form.dataset.confirm)) event.preventDefault(); return; }
    event.preventDefault(); pendingForm = form;
    document.getElementById('confirm-message').textContent = form.dataset.confirm;
    modal.show();
  }));
  document.getElementById('confirm-submit')?.addEventListener('click', () => {
    if (!pendingForm) return;
    pendingForm.dataset.confirmed = 'true'; pendingForm.requestSubmit(); modal.hide();
  });
  const form = document.getElementById('reserva-form');
  if (form) {
    const room = form.querySelector('#habitacion_id'), rate = form.querySelector('#tarifa');
    const estimate = () => {
      const start = Date.parse(form.fecha_ingreso.value + 'T00:00:00Z');
      const end = Date.parse(form.fecha_salida.value + 'T00:00:00Z');
      const nights = Math.round((end - start) / 86400000), cents = Math.round(Number(rate.value) * 100);
      document.getElementById('reserva-estimate').textContent = nights > 0 && cents > 0
        ? nights + ' noches · Total estimado: ' + new Intl.NumberFormat('es-BO', {style:'currency',currency:'BOB'}).format(nights*cents/100)
        : 'Selecciona fechas válidas y una tarifa para calcular el total.';
    };
    room.addEventListener('change', () => { rate.value = room.selectedOptions[0]?.dataset.precio || ''; estimate(); });
    form.addEventListener('input', estimate); estimate();
  }
});
