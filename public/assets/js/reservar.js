// Reserva paso a paso: servicio, barbero, día y hora, datos.
jQuery(function ($) {
  'use strict';
  const $pasos = $('#steps');
  if (!$pasos.length) return;
  const cita = { servicio: null, barbero: null, fecha: null, inicio: null };
  const texto = { servicio: '', barbero: '', fecha: '', inicio: '' };
  let paso = 0, consulta = 0;

  const marcar = ($grupo, $boton) => { $grupo.attr('aria-pressed', false); $boton.attr('aria-pressed', true); };
  const siguiente = () => cita.servicio === null ? 0 : cita.barbero === null ? 1 : cita.inicio === null ? 2 : 3;

  function mostrar(n) {
    paso = n;
    $pasos.find('[data-paso]').each(function () { this.hidden = Number($(this).data('paso')) !== n; });
    $pasos.find('.prog').attr('aria-label', `Paso ${n + 1} de 4`).find('i').each(function (i) { $(this).toggleClass('on', i <= n); });
    const elegido = [['Servicio', texto.servicio], ['Barbero', texto.barbero], ['Día y hora', `${texto.fecha}, ${texto.inicio}`]].slice(0, n);
    $('#elegido').prop('hidden', !n).empty().append(elegido.map(([que, valor], i) =>
      $('<button type="button">').attr('data-ir', i).append($('<span>').append($('<small>').text(que), $('<b>').text(valor)), '<u>Cambiar</u>')));
    $pasos.find('.err').text('');
    const $dia = $('.day[aria-pressed=true]');
    if (n === 2 && $dia.length) $('.days').scrollLeft($dia[0].offsetLeft - $('.days')[0].offsetLeft - 90);
    $pasos.find(`[data-paso=${n}] h2`)[0].focus({ preventScroll: true });
    if ($pasos[0].getBoundingClientRect().top < 0) $pasos[0].scrollIntoView();
  }

  function cargarHoras() {
    const n = ++consulta;
    $('#horas').html('<p class="mute">Buscando horas libres…</p>');
    return $.getJSON($pasos.data('url') + '/horas', { servicio: cita.servicio, barbero: cita.barbero, fecha: cita.fecha })
      .done(r => {
        if (n !== consulta) return; // ya se eligió otro día
        let sigue = false;
        const $s = $('<div class="slots">');
        $.each(r.grupos, (nombre, horas) => {
          $s.append($('<h3>').text(nombre), horas.map(h => {
            const igual = h.inicio === cita.inicio;
            sigue = sigue || igual;
            return $('<button type="button" class="slot">').attr({ 'data-inicio': h.inicio, 'aria-pressed': igual }).text(h.texto);
          }));
        });
        if (!sigue) cita.inicio = null;
        $('#horas').html($s.children().length ? $s : '<p>No quedan horas libres ese día. Prueba con otro día u otro barbero.</p>');
      })
      .fail(x => { if (n === consulta) { cita.inicio = null; $('#horas').html($('<p class="err">').text(Motilapp.error(x))); } });
  }
  // Tras cambiar algo ya elegido, conserva la hora si sigue libre.
  function continuar() {
    if (cita.barbero === null || !cita.fecha) { mostrar(siguiente()); return; }
    if (cita.inicio === null) mostrar(2);
    cargarHoras().always(() => mostrar(siguiente()));
  }

  $pasos
    .on('click', '[data-servicio]', function () {
      const $b = $(this), id = String($b.data('servicio'));
      marcar($('[data-servicio]'), $b);
      cita.servicio = id;
      texto.servicio = $b.data('resumen');
      $('#precio').text($b.data('precio'));
      const $barberos = $('[data-barbero]').each(function () {
        const hace = $(this).attr('data-hace');
        this.hidden = hace !== 'todos' && !hace.includes(`,${id},`);
      });
      const hay = $barberos.filter('[data-barbero!=""]').filter(function () { return !this.hidden; }).length > 0;
      if (!hay) $barberos.prop('hidden', true);
      $('#sin-barbero').prop('hidden', hay);
      if ($barberos.filter('[aria-pressed=true]').prop('hidden')) { cita.barbero = null; $barberos.attr('aria-pressed', false); }
      continuar();
    })
    .on('click', '[data-barbero]', function () {
      marcar($('[data-barbero]'), $(this));
      cita.barbero = $(this).attr('data-barbero');
      texto.barbero = $(this).data('resumen');
      if (!cita.fecha) elegirDia($('.day:not(:disabled)').first());
      if (cita.fecha) continuar(); else mostrar(2);
    })
    .on('click', '.day', function () { elegirDia($(this)); cita.inicio = null; cargarHoras(); })
    .on('click', '.slot', function () {
      marcar($('.slot'), $(this));
      cita.inicio = Number($(this).attr('data-inicio'));
      texto.inicio = $(this).text();
      mostrar(3);
    })
    .on('click', '[data-ir]', function () {
      const n = Number($(this).attr('data-ir'));
      mostrar(n);
      if (n === 2) cargarHoras();
    });

  function elegirDia($d) {
    if (!$d.length) return;
    marcar($('.day'), $d);
    cita.fecha = $d.attr('data-fecha');
    texto.fecha = $d.data('resumen');
    $('.day').closest('section').find('.err').text('');
  }

  $('#bookf')
    // Se copia la elección antes de que el envío general lea el formulario.
    .on('submit', function () { $.each(cita, (k, v) => { this.elements[k].value = v; }); })
    // Si otra persona tomó la hora, vuelve a las horas libres y dice por qué.
    .on('motilapp:fallo', (e, mensaje) => cargarHoras().always(() => {
      if (siguiente() !== paso) mostrar(siguiente());
      $pasos.find(`[data-paso=${paso}] .err`).first().text(mensaje);
    }));
});
