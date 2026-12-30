// Panel de la barbería: agenda, horarios, días cerrados, logo y enlace.
jQuery(function ($) {
  'use strict';
  // --- Agenda ---
  function filtrar() {
    const id = sessionStorage.getItem('barbero') || '', $b = $(`#aglist [data-filtro="${id}"]`);
    const activo = $b.length ? id : '';
    $('#aglist [data-filtro]').each(function () { $(this).attr('aria-pressed', $(this).attr('data-filtro') === activo); });
    const visibles = $('#aglist .ag').filter(function () {
      this.hidden = activo !== '' && $(this).attr('data-de') !== activo;
      return !this.hidden;
    }).length;
    $('#aglist').toggleClass('filtrada', activo !== '');
    $('#sin-citas').prop('hidden', visibles > 0);
  }
  if ($('#agenda').length) {
    filtrar();
    $(document)
      .on('click', '[data-filtro]', function () { sessionStorage.setItem('barbero', $(this).attr('data-filtro')); filtrar(); })
      .on('change', '#adate', function () { if (this.value) location.href = $(this).data('url') + this.value; });
    // Se actualiza sola cada minuto: así aparecen las citas nuevas.
    setInterval(() => {
      if (document.hidden || Motilapp.abierta() || $(document.activeElement).is('input')) return;
      const x = $('#aglist .filt').scrollLeft();
      $('#agenda').load(`${location.href} #agenda > *`, () => { filtrar(); $('#aglist .filt').scrollLeft(x); });
    }, 60000);
  }

  // --- Horarios y días ---
  $(document)
    .on('change', '[data-dia] input[type=checkbox]', function () {
      const $d = $(this).closest('[data-dia]');
      $d.find('.t').prop('hidden', !this.checked);
      $d.find('.no').prop('hidden', this.checked);
    })
    .on('change', '[data-propio]', function () { $('#ownh').prop('hidden', !this.checked); })
    .on('click', '[data-agregar-dia]', function () {
      const $f = $(this).closest('[data-dias]'), $i = $f.find('.nuevo-dia'), dia = $i.val();
      if (!dia) return;
      if (!$f.find(`input[value="${dia}"]`).length) {
        const nombre = new Intl.DateTimeFormat('es', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' }).format(new Date(dia));
        $('<span class="chip">').append($('<input type="hidden" name="dias[]">').attr('value', dia), document.createTextNode(nombre),
          $('<button type="button" data-quitar-dia>×</button>').attr('aria-label', `Quitar ${nombre}`)).appendTo($f.find('.chips'));
      }
      $i.val('');
    })
    .on('click', '[data-quitar-dia]', function () { $(this).closest('.chip').remove(); })
    .on('click', '[data-copiar]', function () {
      const $b = $(this), mal = () => $b.closest('.stackv').find('.err').text('No se pudo copiar. Mantén presionado el enlace para copiarlo.');
      if (!navigator.clipboard) return mal();
      navigator.clipboard.writeText($b.data('copiar')).then(() => $b.text('Enlace copiado'), mal);
    })
    .on('change', '#logo-file', async function () {
      if (!this.files[0]) return;
      try {
        const logo = await reducir(this.files[0]);
        $.post($(this).data('url'), { logo }).done(Motilapp.terminar).fail(x => Motilapp.aviso(Motilapp.error(x)));
      } catch (e) { Motilapp.aviso(e.message); }
      this.value = '';
    });

  // Reduce la imagen a un cuadro de 256 px. Si tiene transparencia, pone detrás blanco o negro según lo clara que sea.
  async function reducir(archivo) {
    const url = URL.createObjectURL(archivo), N = 256;
    try {
      const im = new Image();
      im.src = url;
      try { await im.decode(); } catch { throw new Error('No pudimos abrir esa imagen. Prueba con un archivo JPG o PNG.'); }
      const w = im.naturalWidth || N, h = im.naturalHeight || N, c = document.createElement('canvas'), x = c.getContext('2d', { willReadFrequently: true });
      c.width = c.height = N;
      const k = N / Math.max(w, h);
      x.drawImage(im, (N - w * k) / 2, (N - h * k) / 2, w * k, h * k);
      const d = x.getImageData(Math.floor((N - w * k) / 2), Math.floor((N - h * k) / 2), Math.max(1, Math.floor(w * k)), Math.max(1, Math.floor(h * k))).data;
      let claro = 0, transparentes = 0, n = 0;
      for (let i = 0; i < d.length; i += 4) {
        if (d[i + 3] < 128) transparentes++;
        else { n++; claro += d[i] * 0.3 + d[i + 1] * 0.59 + d[i + 2] * 0.11; }
      }
      const hueco = transparentes > (transparentes + n) * 0.03, s = (N - (hueco ? 44 : 0)) / Math.max(w, h);
      // Una foto o logo de fondo sólido se extiende con el color de su esquina.
      x.fillStyle = hueco ? (claro / Math.max(n, 1) > 190 ? '#121316' : '#ffffff') : `rgb(${d[0]},${d[1]},${d[2]})`;
      x.fillRect(0, 0, N, N);
      x.imageSmoothingQuality = 'high';
      x.drawImage(im, (N - w * s) / 2, (N - h * s) / 2, w * s, h * s);
      return c.toDataURL('image/jpeg', 0.88);
    } finally { URL.revokeObjectURL(url); }
  }
});
