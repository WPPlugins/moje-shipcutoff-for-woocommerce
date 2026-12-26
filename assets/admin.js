(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var previewWrap = document.getElementById('moje-sc-live-preview');
    var form = document.getElementById('moje-sc-form');
    if (!previewWrap || !form || !window.MojeShipCutoff) return;

    var box = previewWrap.querySelector('.moje-sc-box');
    if (!box) return;

    var widget = window.MojeShipCutoff.initWidget(box);
    if (!widget) return;

    function readConfigFromForm() {
      var cutoffStr = (document.getElementById('moje-sc-cutoff') || {}).value || '14:00';
      var parts = cutoffStr.split(':');
      var cutH = parseInt(parts[0], 10);
      var cutM = parseInt(parts[1], 10);
      if (isNaN(cutH)) cutH = 14;
      if (isNaN(cutM)) cutM = 0;

      var days = [];
      var dayCbs = form.querySelectorAll('.moje-sc-day-cb');
      for (var i = 0; i < dayCbs.length; i++) {
        if (dayCbs[i].checked) {
          days.push(parseInt(dayCbs[i].value, 10));
        }
      }
      if (!days.length) days = [1, 2, 3, 4, 5];

      var tMin = parseInt((document.getElementById('moje-sc-tmin') || {}).value, 10);
      var tMax = parseInt((document.getElementById('moje-sc-tmax') || {}).value, 10);
      if (isNaN(tMin) || tMin < 0) tMin = 1;
      if (isNaN(tMax) || tMax < tMin) tMax = tMin;

      var accent = '#12b76a';
      var radios = form.querySelectorAll('.moje-sc-accent-radio');
      for (var r = 0; r < radios.length; r++) {
        var lbl = radios[r].closest('.moje-sc-swatch');
        if (radios[r].checked) {
          accent = radios[r].value;
          if (lbl) lbl.classList.add('is-active');
        } else if (lbl) {
          lbl.classList.remove('is-active');
        }
      }
      box.style.setProperty('--moje-sc-accent', accent);

      return {
        cutoffHour: cutH,
        cutoffMinute: cutM,
        shippingDays: days,
        transitMin: tMin,
        transitMax: tMax,
        saturdayDelivery: !!((document.getElementById('moje-sc-sat') || {}).checked),
        showSeconds: !!((document.getElementById('moje-sc-seconds') || {}).checked),
        utcOffsetMinutes: (window.mojeSCAdmin && window.mojeSCAdmin.utcOffsetMinutes) || 0,
        locale: (window.mojeSCAdmin && window.mojeSCAdmin.locale) || undefined,
        tomorrowLabel: (window.mojeSCAdmin && window.mojeSCAdmin.tomorrowLabel) || 'tomorrow',
        tplToday: (document.getElementById('moje-sc-tpl-today') || {}).value || '',
        tplNext: (document.getElementById('moje-sc-tpl-next') || {}).value || '',
        tplDelivery: (document.getElementById('moje-sc-tpl-deliv') || {}).value || ''
      };
    }

    function sync() {
      widget.update(readConfigFromForm());
    }

    form.addEventListener('input', sync);
    form.addEventListener('change', sync);
    sync();

    // Toggle inline shortcode copy row when Manual placement is selected.
    var placementEl = document.getElementById('moje-sc-placement');
    var manualCopyEl = document.getElementById('moje-sc-manual-copy');
    if (placementEl && manualCopyEl) {
      var toggleManual = function () {
        manualCopyEl.style.display = placementEl.value === 'manual' ? 'flex' : 'none';
      };
      placementEl.addEventListener('change', toggleManual);
      toggleManual();
    }

    // 1-click Copy Shortcode buttons + auto-select input on click.
    var copyInputs = document.querySelectorAll('.moje-sc-copy-input');
    for (var ci = 0; ci < copyInputs.length; ci++) {
      copyInputs[ci].addEventListener('click', function () {
        this.select();
      });
    }

    var copyBtns = document.querySelectorAll('.moje-sc-copy-btn');
    for (var cb = 0; cb < copyBtns.length; cb++) {
      copyBtns[cb].addEventListener('click', function () {
        var btn = this;
        var text = btn.getAttribute('data-copy') || '[moje_shipcutoff]';
        var origLabel = btn.getAttribute('data-orig-label') || btn.textContent.trim();
        btn.setAttribute('data-orig-label', origLabel);
        var copiedLabel = btn.getAttribute('data-copied') || 'Copied!';

        function markCopied() {
          btn.textContent = copiedLabel;
          btn.classList.add('is-copied');
          setTimeout(function () {
            btn.textContent = origLabel;
            btn.classList.remove('is-copied');
          }, 1600);
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(markCopied, function () {
            var inp = btn.parentNode && btn.parentNode.querySelector('.moje-sc-copy-input');
            if (inp) {
              inp.select();
              try { document.execCommand('copy'); } catch (e) {}
            }
            markCopied();
          });
        } else {
          var inp2 = btn.parentNode && btn.parentNode.querySelector('.moje-sc-copy-input');
          if (inp2) {
            inp2.select();
            try { document.execCommand('copy'); } catch (e) {}
          }
          markCopied();
        }
      });
    }
  });
})();
