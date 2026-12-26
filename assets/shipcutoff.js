(function () {
  'use strict';

  function pad2(n) {
    return n < 10 ? '0' + n : String(n);
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  // Build a virtual UTC Date representing the store's current wall-clock time.
  function getStoreNow(utcOffsetMinutes) {
    var nowMs = Date.now() + (utcOffsetMinutes || 0) * 60000;
    return new Date(nowMs);
  }

  function isoDow(d) {
    var g = d.getUTCDay();
    return g === 0 ? 7 : g; // 1 = Mon .. 7 = Sun
  }

  function sameYmd(a, b) {
    return (
      a.getUTCFullYear() === b.getUTCFullYear() &&
      a.getUTCMonth() === b.getUTCMonth() &&
      a.getUTCDate() === b.getUTCDate()
    );
  }

  function addDeliveryDays(startDate, days, saturdayDelivery) {
    var cur = new Date(startDate.getTime());
    var added = 0;
    var guard = 0;
    while (added < days && guard < 60) {
      cur.setUTCDate(cur.getUTCDate() + 1);
      var dow = isoDow(cur);
      guard++;
      if (dow === 7) continue;
      if (dow === 6 && !saturdayDelivery) continue;
      added++;
    }
    return cur;
  }

  function formatShortDate(d, locale) {
    try {
      return new Intl.DateTimeFormat(locale || undefined, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        timeZone: 'UTC'
      }).format(d);
    } catch (e) {
      return d.toUTCString().slice(0, 11);
    }
  }

  function formatLongDay(d, locale) {
    try {
      return new Intl.DateTimeFormat(locale || undefined, {
        weekday: 'long',
        month: 'short',
        day: 'numeric',
        timeZone: 'UTC'
      }).format(d);
    } catch (e) {
      return d.toUTCString().slice(0, 11);
    }
  }

  function computeEstimate(cfg) {
    var now = getStoreNow(cfg.utcOffsetMinutes || 0);
    var days = Array.isArray(cfg.shippingDays) && cfg.shippingDays.length ? cfg.shippingDays : [1, 2, 3, 4, 5];
    var cutH = typeof cfg.cutoffHour === 'number' ? cfg.cutoffHour : 14;
    var cutM = typeof cfg.cutoffMinute === 'number' ? cfg.cutoffMinute : 0;

    var candidate = new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate(), cutH, cutM, 0));
    var isToday = false;

    for (var i = 0; i < 14; i++) {
      var dow = isoDow(candidate);
      if (days.indexOf(dow) !== -1 && candidate.getTime() > now.getTime()) {
        isToday = sameYmd(candidate, now);
        break;
      }
      candidate.setUTCDate(candidate.getUTCDate() + 1);
      candidate.setUTCHours(cutH, cutM, 0, 0);
    }

    var diffSec = Math.max(0, Math.floor((candidate.getTime() - now.getTime()) / 1000));
    var hours = Math.floor(diffSec / 3600);
    var minutes = Math.floor((diffSec % 3600) / 60);
    var seconds = diffSec % 60;

    var countdown = cfg.showSeconds
      ? hours + 'h ' + pad2(minutes) + 'm ' + pad2(seconds) + 's'
      : hours + 'h ' + pad2(minutes) + 'm';

    var tomorrow = new Date(now.getTime());
    tomorrow.setUTCDate(tomorrow.getUTCDate() + 1);

    var locale = cfg.locale || undefined;
    var dispatchLabel = sameYmd(candidate, tomorrow)
      ? (cfg.tomorrowLabel || 'tomorrow') + ' (' + formatShortDate(candidate, locale) + ')'
      : formatLongDay(candidate, locale);

    var tMin = Math.max(0, parseInt(cfg.transitMin, 10) || 0);
    var tMax = Math.max(tMin, parseInt(cfg.transitMax, 10) || 0);
    var dMin = addDeliveryDays(candidate, tMin, !!cfg.saturdayDelivery);
    var dMax = addDeliveryDays(candidate, tMax, !!cfg.saturdayDelivery);

    var minStr = formatShortDate(dMin, locale);
    var maxStr = formatShortDate(dMax, locale);
    var range = minStr === maxStr ? minStr : minStr + ' – ' + maxStr;

    return {
      isToday: isToday,
      countdown: countdown,
      dispatchLabel: dispatchLabel,
      deliveryRange: range
    };
  }

  function renderBox(el, cfg) {
    var est = computeEstimate(cfg);
    var headEl = el.querySelector('.moje-sc-headline');
    var delivEl = el.querySelector('.moje-sc-delivery-text');
    if (!headEl || !delivEl) return;

    var rawHead = est.isToday ? (cfg.tplToday || '') : (cfg.tplNext || '');
    var rawDeliv = cfg.tplDelivery || '';

    var headHtml = escapeHtml(rawHead)
      .replace(/\{countdown\}/g, '<strong class="moje-sc-countdown">' + escapeHtml(est.countdown) + '</strong>')
      .replace(/\{dispatch_day\}/g, '<strong class="moje-sc-dispatch-day">' + escapeHtml(est.dispatchLabel) + '</strong>');

    var delivHtml = escapeHtml(rawDeliv)
      .replace(/\{delivery_range\}/g, '<strong class="moje-sc-delivery-range">' + escapeHtml(est.deliveryRange) + '</strong>');

    headEl.innerHTML = headHtml;
    delivEl.innerHTML = delivHtml;
  }

  function initWidget(el) {
    var raw = el.getAttribute('data-moje-sc');
    if (!raw) return null;
    var cfg;
    try {
      cfg = JSON.parse(raw);
    } catch (e) {
      return null;
    }

    renderBox(el, cfg);
    var timer = setInterval(function () {
      if (!document.hidden) {
        renderBox(el, cfg);
      }
    }, 1000);

    return {
      update: function (nextCfg) {
        cfg = Object.assign({}, cfg, nextCfg);
        renderBox(el, cfg);
      },
      destroy: function () {
        clearInterval(timer);
      }
    };
  }

  window.MojeShipCutoff = {
    initWidget: initWidget,
    renderBox: renderBox
  };

  document.addEventListener('DOMContentLoaded', function () {
    var boxes = document.querySelectorAll('.moje-sc-box[data-moje-sc]');
    for (var i = 0; i < boxes.length; i++) {
      if (!boxes[i].closest('#moje-sc-live-preview')) {
        initWidget(boxes[i]);
      }
    }
  });
})();
