// Comportamiento común: envío de formularios, ventanas, confirmaciones y avisos.
const Motilapp = (function ($) {
  'use strict';
  const $dlg = $('#dlg'), dlg = $dlg[0];
  let reloj;

  $.ajaxSetup({ headers: { 'X-CSRF-Token': $('meta[name=csrf]').attr('content') } });

  function aviso(texto) {
    clearTimeout(reloj);
    $('#toast').text(texto);
    reloj = setTimeout(() => $('#toast').text(''), 4000);
  }
  function error(xhr) {
    if (xhr.status === 401 && $('.panel').length) location.reload();
    return (xhr.responseJSON && xhr.responseJSON.error) || 'No hay conexión. Revisa tu internet e intenta de nuevo.';
  }
  function abrir(html) {
    $dlg.html(html);
    if (!dlg.open) dlg.showModal();
    dlg.scrollTop = 0;
  }
  function ventana(url) {
    return $.get(url).done(abrir).fail(x => aviso(error(x)));
  }
  // Lo que el servidor pide hacer después de guardar.
  function terminar(r) {
    if (r.ir) { location.href = r.ir; return; }
    if (r.aviso) sessionStorage.setItem('aviso', r.aviso);
    if (r.ventana) sessionStorage.setItem('ventana', r.ventana);
    location.reload();
  }
  // Muestra el error donde la persona está mirando: en la ventana abierta o abajo.
  function fallo(x, $cerca) {
    const $err = $cerca.closest('form, dialog > *').find('.err').first();
    if ($err.length) $err.text(error(x)); else aviso(error(x));
  }
  function dinero(n) { return '$' + String(n).replace(/\B(?=(\d{3})+$)/g, '.'); }

  $(document)
    .on('submit', 'form[data-ajax]', function (e) {
      e.preventDefault();
      const $f = $(this), $btn = $f.find('button:not([type])'), $err = $f.find('.err');
      if ($btn.prop('disabled')) return;
      $btn.prop('disabled', true);
      $err.text('');
      $.post($f.attr('action'), $f.serialize())
        .done(r => {
          if ($f.is('[data-quedarse]')) { $f.html($('<p class="note">').text(r.aviso)); return; }
          terminar(r);
        })
        .fail(x => {
          $btn.prop('disabled', false);
          $err.text(error(x));
          $f.trigger('motilapp:fallo', [error(x)]);
        });
    })
    .on('click', '[data-post]', function () {
      const $b = $(this).prop('disabled', true);
      $.post($b.data('post'), $b.attr('data-campos') || '').done(terminar).fail(x => { $b.prop('disabled', false); fallo(x, $b); });
    })
    .on('click', '[data-ventana]', function () { ventana($(this).data('ventana')); })
    .on('click', '[data-cerrar]', () => dlg.close())
    .on('click', '[data-confirmar]', function () {
      const d = $(this).data();
      abrir($('<div class="stackv">').append(
        $('<h2 id="dlg-t">').text(d.titulo), $('<p>').text(d.texto), '<p class="err" role="alert"></p>',
        $('<div class="acts">').append(
          $('<button class="btn bad">').text(d.boton).attr('data-post', d.confirmar),
          '<button class="btn alt" data-cerrar>Volver</button>')));
    })
    // Escribe los puntos de miles mientras se digita: 25000 se ve $25.000.
    .on('input', '[data-dinero]', function () {
      const n = this.value.replace(/\D/g, '').slice(0, 9);
      this.value = n === '' ? '' : dinero(Number(n));
    });

  $('#zona').val(Intl.DateTimeFormat().resolvedOptions().timeZone);

  const pendiente = k => { const v = sessionStorage.getItem(k); sessionStorage.removeItem(k); return v; };
  const a = pendiente('aviso'), v = pendiente('ventana');
  if (a) aviso(a);
  if (v) ventana(v);

  return { aviso, error, dinero, terminar, abierta: () => dlg.open };
})(jQuery);
