// Nicole's Flowers & Greens - Main JS

// ------------------------------------------------------------------
// Theme: key ay 'theme' (tugma sa header ng customer at admin).
// Ang click ay hawak ng inline script sa header; dito ay sync lang ng icon.
// ------------------------------------------------------------------
(function () {
  if (window.__nicoleThemeBound) return;
  window.__nicoleThemeBound = true;

  var root = document.documentElement;
  var STORAGE_KEY = 'theme';
  var TOGGLE_SELECTOR = '[data-theme-toggle], #themeToggle, .theme-toggle';

  function readSaved() {
    try {
      return localStorage.getItem(STORAGE_KEY) || localStorage.getItem('nicole-theme');
    } catch (e) {
      return null;
    }
  }

  function updateButtons(theme) {
    var isLight = theme === 'light';
    var label = isLight ? 'Switch to dark mode' : 'Switch to light mode';
    document.querySelectorAll(TOGGLE_SELECTOR).forEach(function (btn) {
      btn.setAttribute('aria-label', label);
      btn.setAttribute('title', label);
      btn.setAttribute('aria-pressed', isLight ? 'true' : 'false');
      var icon = btn.querySelector('i');
      if (icon) {
        icon.classList.toggle('fa-sun', !isLight);
        icon.classList.toggle('fa-moon', isLight);
      }
    });
  }

  function applyTheme(theme) {
    root.setAttribute('data-theme', theme === 'light' ? 'light' : 'dark');
    updateButtons(theme);
  }

  var initial = readSaved() || root.getAttribute('data-theme') || 'dark';
  applyTheme(initial === 'light' ? 'light' : 'dark');

  document.addEventListener('DOMContentLoaded', function () {
    updateButtons(root.getAttribute('data-theme') || 'dark');
  });

  // Fallback lang: kung walang inline script sa header na humawak ng click.
  // Kapag may header handler, hindi ito aabot dito (stopImmediatePropagation).
  document.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest(TOGGLE_SELECTOR) : null;
    if (!btn) return;
    e.preventDefault();
    var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
    applyTheme(next);
    try {
      localStorage.setItem(STORAGE_KEY, next);
    } catch (error) {
      console.error('Unable to save the selected color theme.', error);
    }
  });
})();

document.addEventListener('DOMContentLoaded', function () {
  // Bootstrap tooltips
  if (window.bootstrap) {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
      return new bootstrap.Tooltip(tooltipTriggerEl);
    });
  }

  // Password show / hide
  document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = document.getElementById(button.getAttribute('data-toggle-password'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      var icon = button.querySelector('i');
      if (icon) {
        icon.classList.toggle('fa-eye', !show);
        icon.classList.toggle('fa-eye-slash', show);
      }
    });
  });

  // Character counters
  document.querySelectorAll('[data-char-count]').forEach(function (field) {
    var target = document.getElementById(field.getAttribute('data-char-count'));
    var update = function () {
      if (target) target.textContent = field.value.length;
    };
    field.addEventListener('input', update);
    update();
  });

  // Selectable radio cards
  document.querySelectorAll('.radio-card input[type="radio"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      var group = radio.closest('.radio-cards');
      if (!group) return;
      group.querySelectorAll('.radio-card').forEach(function (card) {
        card.classList.toggle('selected', card.contains(radio) && radio.checked);
      });
    });
  });

  // Row links use a real link inside; stop it firing twice from the row handler.
  document.querySelectorAll('tr[onclick] a').forEach(function (link) {
    link.addEventListener('click', function (event) {
      event.stopPropagation();
    });
  });

  // Auto-hide alerts after 6 seconds
  // (hindi isasama ang alerts na may data-persist, hal. checkout errors, at ang cart toast)
  setTimeout(function () {
    var alerts = document.querySelectorAll('.alert:not([data-persist]):not(.cart-toast)');
    alerts.forEach(function (alert) {
      if (window.bootstrap) {
        var bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
      }
    });
  }, 6000);

  // ------------------------------------------------------------------
  // Checkout: proof of payment (required) + reference number (digits, max 13)
  // ------------------------------------------------------------------
  (function () {
    var form = document.getElementById('checkoutForm');
    if (!form) return;

    var proof = document.getElementById('payment_proof');
    var proofGroup = document.getElementById('proofGroup');
    var proofErr = document.getElementById('proofError');
    var serverError = document.getElementById('checkoutError');
    var MAX_SIZE = 5 * 1024 * 1024; // 5MB
    var ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];

    if (serverError) {
      serverError.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function showProofError(msg) {
      if (!proofErr) return;
      proofErr.textContent = msg;
      proofErr.style.display = msg ? 'block' : 'none';
      if (proofGroup) proofGroup.classList.toggle('has-error', !!msg);
    }

    function checkProof() {
      var file = proof && proof.files && proof.files[0];
      if (!file) {
        return 'Please upload your proof of payment before placing your order.';
      }
      var ext = (file.name.split('.').pop() || '').toLowerCase();
      if (ALLOWED_EXT.indexOf(ext) === -1) {
        return 'Proof of payment must be an image (JPG, PNG, GIF, WEBP) or a PDF file.';
      }
      if (file.size > MAX_SIZE) {
        return 'Proof of payment must be 5MB or smaller.';
      }
      return '';
    }

    if (proof) {
      proof.addEventListener('change', function () {
        var hasFile = proof.files && proof.files.length;
        showProofError(hasFile ? checkProof() : '');
      });
    }

    // ---- Reference number: digits only, max 13 ----
    var ref = document.getElementById('reference_number');
    var refGroup = document.getElementById('referenceGroup');
    var refErr = document.getElementById('referenceError');
    var REF_MAX = 13;

    function showRefError(msg) {
      if (!refErr) return;
      refErr.textContent = msg;
      refErr.style.display = msg ? 'block' : 'none';
      if (refGroup) refGroup.classList.toggle('has-error', !!msg);
    }

    function checkRef() {
      var value = ref ? ref.value.trim() : '';
      if (!value) return 'Please enter your payment reference number.';
      if (!/^\d+$/.test(value)) return 'Reference number must contain digits only.';
      if (value.length > REF_MAX) return 'Reference number must be at most ' + REF_MAX + ' digits.';
      return '';
    }

    if (ref) {
      ref.addEventListener('input', function () {
        var cleaned = ref.value.replace(/\D/g, '').slice(0, REF_MAX);
        if (ref.value !== cleaned) ref.value = cleaned;
        showRefError('');
      });
    }

    form.addEventListener('submit', function (e) {
      var proofMsg = checkProof();
      var refMsg = checkRef();

      showProofError(proofMsg);
      showRefError(refMsg);

      if (proofMsg || refMsg) {
        e.preventDefault();
        var target = proofMsg ? proof : ref;
        if (target) {
          target.scrollIntoView({ behavior: 'smooth', block: 'center' });
          target.focus();
        }
      }
    });
  })();

  // ------------------------------------------------------------------
  // AJAX add-to-cart: no page refresh / no jump to top
  // ------------------------------------------------------------------
  function showCartToast(message, isError) {
    var toast = document.createElement('div');
    toast.className = 'alert cart-toast ' + (isError ? 'alert-error' : 'alert-success');
    toast.setAttribute('role', isError ? 'alert' : 'status');
    toast.setAttribute('aria-live', isError ? 'assertive' : 'polite');
    toast.textContent = message;
    var cartLink = document.querySelector('.site-header .customer-icon-nav .customer-nav-item[href="cart.php"]');
    var header = document.querySelector('.site-header');
    var cartBounds = cartLink ? cartLink.getBoundingClientRect() : null;
    var headerBounds = header ? header.getBoundingClientRect() : null;
    toast.style.top = cartBounds ? (cartBounds.bottom + 8) + 'px' : (headerBounds ? (headerBounds.bottom + 8) + 'px' : '20px');
    toast.style.left = '8px';
    document.body.appendChild(toast);
    if (cartBounds) {
      var toastBounds = toast.getBoundingClientRect();
      var centeredLeft = cartBounds.left + (cartBounds.width - toastBounds.width) / 2;
      toast.style.left = Math.max(8, Math.min(centeredLeft, window.innerWidth - toastBounds.width - 8)) + 'px';
    } else if (headerBounds) {
      var headerToastBounds = toast.getBoundingClientRect();
      toast.style.left = Math.max(8, (window.innerWidth - headerToastBounds.width) / 2) + 'px';
    } else {
      toast.style.left = 'auto';
      toast.style.right = '20px';
    }
    setTimeout(function () {
      toast.style.opacity = '0';
      toast.style.transition = 'opacity 0.2s';
      setTimeout(function () { toast.remove(); }, 200);
    }, 800);
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || String(form.method).toLowerCase() !== 'post') return;
    var action = form.getAttribute('action') || '';
    if (action.indexOf('cart_action.php') === -1) return;
    var actionInput = form.querySelector('input[name="action"]');
    if (!actionInput || ['add', 'update', 'remove'].indexOf(actionInput.value) === -1) return;

    e.preventDefault();
    var cartAction = actionInput.value;
    var formData = new FormData(form);
    fetch(action, {
      method: 'POST',
      body: formData,
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin'
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data && data.redirect) {
          window.location.href = data.redirect;
          return;
        }
        if (data && data.success) {
          showCartToast(data.message || (cartAction === 'add' ? 'Added to cart.' : 'Cart updated.'), false);
          if (typeof data.cartCount !== 'undefined') {
            var badge = document.querySelector('.cart-count');
            if (badge) badge.textContent = '(' + data.cartCount + ')';
          }
          if (cartAction === 'update') {
            var qtySpan = form.querySelector('.qty-value');
            if (qtySpan && typeof data.quantity !== 'undefined') qtySpan.textContent = data.quantity;
          }
          if (cartAction === 'remove') {
            var item = form.closest('.cart-item');
            if (item) item.remove();
          }
          if (typeof data.subtotal !== 'undefined') {
            var money = '₱' + Number(data.subtotal).toLocaleString();
            var line = document.querySelector('.summary-line strong');
            if (line) line.textContent = money;
            var total = document.querySelector('.summary-total strong');
            if (total) total.textContent = money;
          }
          if (data.cartCount === 0) {
            window.location.reload();
          }
        } else {
          showCartToast((data && data.message) || 'Could not add to cart.', true);
        }
      })
      .catch(function () {
        form.submit();
      });
  });
});