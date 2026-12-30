// Buscador del inicio y del panel del administrador, con filtro por estado.
jQuery(function ($) {
  'use strict';
  const plano = s => String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  const $items = $('#lista').children();
  let estado = '';

  function filtrar() {
    const q = plano($('#buscar').val()).trim();
    const visibles = $items.filter(function () {
      const ok = plano($(this).attr('data-texto')).includes(q) && (!estado || $(this).attr('data-es') === estado);
      this.hidden = !ok;
      return ok;
    }).length;
    $('#vacio').prop('hidden', visibles > 0);
  }
  $('#buscar').on('input', filtrar);
  $('#estados').on('click', 'button', function () {
    estado = $(this).attr('data-estado');
    $(this).attr('aria-pressed', true).siblings().attr('aria-pressed', false);
    filtrar();
  });
  if ($items.length) filtrar();

  // Ventana de cada barbería y del aviso por WhatsApp.
  $(document)
    .on('change', '#pay-m', function () { $('#pay-a').val(Motilapp.dinero($(this).data('precio') * this.value)); })
    .on('input', '#wa-t', function () {
      const $a = $('#wa-go');
      $a.attr('href', $a.attr('href').split('?')[0] + '?text=' + encodeURIComponent(this.value));
    });
});
