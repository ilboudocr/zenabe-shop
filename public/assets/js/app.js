/* ZENABE SHOP — interactions front (vanilla JS, sans dépendance) */
(function () {
  'use strict';

  /* ------------------------------ Menu mobile ------------------------- */
  var menu = document.getElementById('mobileMenu');
  function openMenu() {
    if (!menu) return;
    menu.hidden = false;
    menu.classList.add('is-open');
    document.body.style.overflow = 'hidden';
    var closeBtn = menu.querySelector('[data-menu-close]');
    if (closeBtn) closeBtn.focus();
  }
  function closeMenu() {
    if (!menu) return;
    menu.classList.remove('is-open');
    menu.hidden = true;
    document.body.style.overflow = '';
  }
  document.querySelectorAll('[data-menu-open]').forEach(function (btn) {
    btn.addEventListener('click', openMenu);
  });
  document.querySelectorAll('[data-menu-close]').forEach(function (btn) {
    btn.addEventListener('click', closeMenu);
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') closeMenu();
  });

  /* --------------------------- Quantités ------------------------------ */
  document.querySelectorAll('.qty').forEach(function (wrapper) {
    var input = wrapper.querySelector('input[type="number"]');
    if (!input) return;
    wrapper.querySelectorAll('[data-qty]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var step = parseInt(btn.getAttribute('data-qty'), 10) || 1;
        var min = parseInt(input.min || '1', 10);
        var max = parseInt(input.max || '999', 10);
        var next = (parseInt(input.value, 10) || min) + step;
        next = Math.min(max, Math.max(min, next));
        input.value = next;
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
    if (input.hasAttribute('data-auto-submit')) {
      input.addEventListener('change', function () {
        var form = input.closest('form');
        if (form) form.submit();
      });
    }
  });

  /* --------------------- Sélection taille / couleur ------------------- */
  var sizeGrid = document.getElementById('sizeGrid');
  var sizeInput = document.getElementById('sizeInput');
  if (sizeGrid && sizeInput) {
    sizeGrid.querySelectorAll('[data-size]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (btn.disabled) return;
        sizeGrid.querySelectorAll('[data-size]').forEach(function (b) { b.classList.remove('is-active'); });
        btn.classList.add('is-active');
        sizeInput.value = btn.getAttribute('data-size');
      });
    });
  }
  var colorGrid = document.getElementById('colorGrid');
  var colorInput = document.getElementById('colorInput');
  if (colorGrid && colorInput) {
    colorGrid.querySelectorAll('[data-color]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        colorGrid.querySelectorAll('[data-color]').forEach(function (b) { b.classList.remove('is-active'); });
        btn.classList.add('is-active');
        colorInput.value = btn.getAttribute('data-color');
      });
    });
  }

  /* ------------------------- Galerie produit -------------------------- */
  var galleryMain = document.getElementById('galleryMain');
  document.querySelectorAll('[data-gallery-thumb]').forEach(function (thumb) {
    thumb.addEventListener('click', function () {
      if (!galleryMain) return;
      galleryMain.src = thumb.getAttribute('data-src');
      document.querySelectorAll('[data-gallery-thumb]').forEach(function (t) { t.classList.remove('is-active'); });
      thumb.classList.add('is-active');
    });
  });

  /* ------------------------------ Onglets ----------------------------- */
  document.querySelectorAll('.tab-nav button[data-tab]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var name = btn.getAttribute('data-tab');
      document.querySelectorAll('.tab-nav button').forEach(function (b) { b.classList.remove('is-active'); });
      document.querySelectorAll('.tab-panel').forEach(function (p) { p.classList.remove('is-active'); });
      btn.classList.add('is-active');
      var panel = document.getElementById('tab-' + name);
      if (panel) panel.classList.add('is-active');
    });
  });

  /* --------------------- Confirmation avant action -------------------- */
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (event) {
      if (!window.confirm(el.getAttribute('data-confirm') || 'Confirmer cette action ?')) {
        event.preventDefault();
      }
    });
  });

  /* ------------------ Frais de livraison (checkout) ------------------- */
  var zoneSelect = document.querySelector('[data-zone-select]');
  if (zoneSelect) {
    var feeTarget = document.querySelector('[data-delivery-fee]');
    var totalTarget = document.querySelector('[data-total]');
    var subtotalText = totalTarget ? totalTarget.textContent : '';
    var subtotal = 0;
    var digits = subtotalText.replace(/[^\d]/g, '');
    if (digits) subtotal = parseInt(digits, 10);
    var discountRow = document.querySelector('[data-discount]');
    var discount = discountRow ? parseInt(discountRow.getAttribute('data-discount'), 10) || 0 : 0;

    function formatFcfa(value) {
      return new Intl.NumberFormat('fr-FR').format(Math.round(value)).replace(/\u202f/g, ' ') + ' FCFA';
    }
    function refresh() {
      var option = zoneSelect.options[zoneSelect.selectedIndex];
      var fee = option ? parseFloat(option.getAttribute('data-fee') || '0') : 0;
      if (feeTarget) feeTarget.textContent = option && option.value ? formatFcfa(fee) : '—';
      if (totalTarget) totalTarget.textContent = formatFcfa(Math.max(0, subtotal - discount + fee));
    }
    zoneSelect.addEventListener('change', refresh);
    refresh();
  }

  /* --------------------- Disparition des messages --------------------- */
  document.querySelectorAll('.flash').forEach(function (flash) {
    setTimeout(function () {
      flash.style.transition = 'opacity .4s ease';
      flash.style.opacity = '0';
      setTimeout(function () { flash.remove(); }, 400);
    }, 6000);
  });

  /* ------------- Anti double-envoi des formulaires POST --------------- */
  document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function () {
      var btn = form.querySelector('button[type="submit"]');
      if (btn && !btn.hasAttribute('data-keep-enabled')) {
        setTimeout(function () { btn.disabled = true; }, 10);
        setTimeout(function () { btn.disabled = false; }, 4000);
      }
    });
  });
})();
