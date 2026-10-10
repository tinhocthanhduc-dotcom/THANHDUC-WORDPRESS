(function () {
  'use strict';
  var backdrop, input, opener;

  function mobile() { return window.matchMedia('(max-width: 849px)').matches; }

  function ensureDialog() {
    if (backdrop) return;
    backdrop = document.createElement('div');
    backdrop.className = 'tdt-mobile-search-overlay';
    backdrop.hidden = true;
    backdrop.innerHTML = '<div class="tdt-mobile-search-panel" role="dialog" aria-modal="true" aria-label="Tìm kiếm sản phẩm">' +
      '<button type="button" class="tdt-mobile-search-close" aria-label="Đóng tìm kiếm">×</button>' +
      '<form role="search" method="get" action="/">' +
      '<label for="tdt-mobile-search-input">Tìm máy in, mực in</label>' +
      '<div class="tdt-mobile-search-row"><input id="tdt-mobile-search-input" name="s" type="search" required autocomplete="off" placeholder="Nhập mã mực hoặc model máy in">' +
      '<input type="hidden" name="post_type" value="product">' +
      '<button type="submit">Tìm kiếm</button></div></form></div>';
    document.body.appendChild(backdrop);
    input = backdrop.querySelector('input[name="s"]');
    backdrop.querySelector('.tdt-mobile-search-close').addEventListener('click', close);
    backdrop.addEventListener('click', function (event) {
      if (event.target === backdrop) close();
    });
    backdrop.addEventListener('keydown', function (event) {
      if (event.key === 'Tab') {
        var focusable = [backdrop.querySelector('.tdt-mobile-search-close'), input, backdrop.querySelector('[type="submit"]')];
        var i = focusable.indexOf(document.activeElement);
        if (event.shiftKey && i === 0) { event.preventDefault(); focusable[2].focus(); }
        else if (!event.shiftKey && i === 2) { event.preventDefault(); focusable[0].focus(); }
      }
    });
  }
  function open(trigger) {
    ensureDialog();
    opener = trigger;
    // Close an open Flatsome off-canvas before displaying the search dialog.
    if (window.jQuery && window.jQuery.magnificPopup && window.jQuery.magnificPopup.instance && window.jQuery.magnificPopup.instance.isOpen) {
      window.jQuery.magnificPopup.close();
    }
    backdrop.hidden = false;
    document.body.classList.add('tdt-mobile-search-open');
    input.focus();
  }
  function close() {
    if (!backdrop || backdrop.hidden) return;
    backdrop.hidden = true;
    document.body.classList.remove('tdt-mobile-search-open');
    if (opener && opener.isConnected) opener.focus();
  }
  function isSearchTrigger(element) {
    if (!element || !element.closest) return false;
    var candidate = element.closest('a, button');
    if (!candidate) return false;
    if (candidate.matches('.tdt-mobile-quickbar__item[aria-label="Tìm mực in"]')) return true;
    if (!candidate.closest('#masthead, #header')) return false;
    if (!candidate.closest('.mobile-nav, .header-mobile-nav, .mobile-header, .header-search, li.header-search')) return false;
    if (candidate.closest('form')) return false;
    var href = (candidate.getAttribute('href') || '').toLowerCase();
    var cls = (candidate.className || '').toString().toLowerCase();
    var label = (candidate.getAttribute('aria-label') || '').toLowerCase();
    var title = (candidate.getAttribute('title') || '').toLowerCase();
    return /search-lightbox|search-form|#search/.test(href) ||
      /search-icon|header-search|search-toggle/.test(cls) ||
      /search|tìm kiếm/.test(label + ' ' + title) ||
      !!candidate.querySelector('.icon-search, svg.lucide-search, .search-icon');
  }
  document.addEventListener('click', function (event) {
    if (!mobile() || !isSearchTrigger(event.target)) return;
    var trigger = event.target.closest('a, button');
    event.preventDefault();
    event.stopPropagation();
    event.stopImmediatePropagation();
    open(trigger);
  }, true);
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') close();
  });
  window.addEventListener('resize', function () { if (!mobile()) close(); });
}());
