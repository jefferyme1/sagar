/**
 * PharmaWholesale UK — Premium UI Scripts
 * Version 2.0 | ES6+ | No jQuery
 * ============================================================
 */

;(function (window, document) {
  'use strict';

  /* ============================================================
     1. PharmaUI Namespace
     ============================================================ */
  window.PharmaUI = {};

  /* ============================================================
     2. Page Load Fade-In Animation
     ============================================================ */
  document.addEventListener('DOMContentLoaded', function () {
    document.body.classList.add('pharma-body');
    const content = document.getElementById('pharmaContent');
    if (content) {
      content.style.opacity = '0';
      requestAnimationFrame(function () {
        content.style.transition = 'opacity 0.35s ease';
        content.style.opacity = '1';
      });
    }
    PharmaUI._init();
  });

  /* ============================================================
     3. Master Init
     ============================================================ */
  PharmaUI._init = function () {
    PharmaUI.sidebar.init();
    PharmaUI.activeNav();
    PharmaUI.flashAutoDissmiss();
    PharmaUI.tables.initSort();
    PharmaUI.categoryCards.init();
    PharmaUI.invoice.init();
    PharmaUI.addressCopy.init();
    PharmaUI.slug.init();
    PharmaUI.compliance.init();
    PharmaUI.capaToggle.init();
    PharmaUI.followUpToggle.init();
    PharmaUI.kpiCounters.init();
    PharmaUI.licenceDays.init();
    PharmaUI.datePicker.init();
    PharmaUI.sortCode.init();
    PharmaUI.vatNumber.init();
    PharmaUI.nhsToggle.init();
    PharmaUI.darkMode.init();
    PharmaUI.confirmDelete.init();
    PharmaUI.formValidation.init();
    PharmaUI.globalSearch.init();
    PharmaUI.paymentTerms.init();
    PharmaUI.lineItems.init();
    PharmaUI.lookupPicker.init();
    PharmaUI.liveSuggest.init();
    PharmaUI.searchableSelect.init();
    PharmaUI.topbarNav.init();
    PharmaUI.smartAttachment.init();
    PharmaUI.processFlashMessages();
  };

  /* ============================================================
     Topbar Back + Home
     ============================================================ */
  PharmaUI.topbarNav = {
    init: function () {
      const btn = document.getElementById('topbarBackBtn');
      if (!btn) return;
      const base = (document.body.getAttribute('data-app-base') || '').replace(/\/$/, '') || '';
      const home = base + '/';
      btn.addEventListener('click', function () {
        // Prefer real history; fall back to dashboard when opened in a new tab / no prior page
        if (window.history.length > 1 && document.referrer) {
          window.history.back();
          return;
        }
        window.location.href = home;
      });
    }
  };

  /* ============================================================
     4. Sidebar Toggle
     ============================================================ */
  PharmaUI.sidebar = {
    STORAGE_KEY: 'pharma_sidebar_collapsed',

    init: function () {
      const toggle   = document.getElementById('sidebarToggle');
      const close    = document.getElementById('sidebarClose');
      const sidebar  = document.getElementById('pharmaSidebar');
      const overlay  = document.getElementById('sidebarOverlay');

      if (!sidebar) return;

      const isDesktop = () => window.innerWidth >= 992;

      // Mobile off-canvas open/close (overlay-based)
      function openMobile() {
        sidebar.classList.add('sidebar-open');
        if (overlay) overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
      }

      function closeMobile() {
        sidebar.classList.remove('sidebar-open');
        if (overlay) overlay.classList.remove('active');
        document.body.style.overflow = '';
      }

      // Desktop collapse/expand (hamburger toggles full sidebar hide,
      // persisted across page loads so the chosen state "sticks" while
      // navigating between modules).
      function setDesktopCollapsed(collapsed) {
        document.body.classList.toggle('sidebar-collapsed', collapsed);
        try { localStorage.setItem(PharmaUI.sidebar.STORAGE_KEY, collapsed ? '1' : '0'); } catch (e) { /* ignore */ }
        if (toggle) toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      }

      // Restore persisted desktop state on load (only matters ≥992px;
      // harmless no-op on mobile since that media query is scoped).
      if (isDesktop()) {
        let stored = null;
        try { stored = localStorage.getItem(PharmaUI.sidebar.STORAGE_KEY); } catch (e) { /* ignore */ }
        if (stored === '1') setDesktopCollapsed(true);
      }

      // Single hamburger button drives both behaviours depending on
      // viewport: mobile = slide-in overlay, desktop = collapse toggle.
      if (toggle) toggle.addEventListener('click', function () {
        if (isDesktop()) {
          setDesktopCollapsed(!document.body.classList.contains('sidebar-collapsed'));
        } else {
          sidebar.classList.contains('sidebar-open') ? closeMobile() : openMobile();
        }
      });

      if (close) close.addEventListener('click', closeMobile);
      if (overlay) overlay.addEventListener('click', closeMobile);

      // Collapsible nav groups (Suppliers, Products, etc. sub-menus)
      document.querySelectorAll('.nav-group-header').forEach(function (header) {
        header.addEventListener('click', function () {
          const group = header.closest('.nav-group');
          if (group) group.classList.toggle('open');
        });
      });

      // Handle resize: reset mobile-only state when crossing breakpoints
      // so the sidebar never gets stuck open off-canvas at desktop width.
      window.addEventListener('resize', function () {
        if (isDesktop()) {
          closeMobile();
        }
      });
    }
  };

  /* ============================================================
     5. Active Nav Detection
     ============================================================ */
  PharmaUI.activeNav = function () {
    // Compare full normalized pathnames, not just the last URL segment,
    // so e.g. "/supplier/create" and "/product/create" (which both end
    // in "/create") no longer both match each other. "/" (dashboard)
    // and legacy "index.php"/"dashboard.php" are treated as equivalent.
    const normalize = function (path) {
      path = (path || '').split('?')[0].split('#')[0];
      path = path.replace(/\/(index\.php|dashboard\.php)$/i, '/');
      if (path.length > 1) path = path.replace(/\/$/, '');
      return path || '/';
    };
    const current = normalize(window.location.pathname);
    let matched = null;
    document.querySelectorAll('.nav-item').forEach(function (link) {
      const href = normalize(link.getAttribute('href'));
      if (href && href === current) {
        link.classList.add('active');
        matched = link;
      } else {
        link.classList.remove('active');
      }
    });
    // Open (and mark active) only the ancestor group of the actually
    // matched link, and close any other previously-open groups so
    // sibling "Add X" pages don't leave every group expanded.
    document.querySelectorAll('.nav-group').forEach(function (group) {
      group.classList.remove('open');
    });
    if (matched) {
      const group = matched.closest('.nav-group');
      if (group) group.classList.add('open');
    }
  };

  /* ============================================================
     6. Toast Notification System
     window.PharmaUI.toast(message, type)
     type: 'success' | 'error' | 'warning' | 'info'
     ============================================================ */
  PharmaUI.toast = function (message, type) {
    type = type || 'info';
    const container = document.getElementById('toastContainer') ||
      (function () {
        const c = document.createElement('div');
        c.id = 'toastContainer';
        c.className = 'position-fixed top-0 end-0 p-3';
        c.style.zIndex = '9999';
        document.body.appendChild(c);
        return c;
      })();

    const icons = {
      success: 'bi-check-circle-fill',
      error:   'bi-x-circle-fill',
      warning: 'bi-exclamation-triangle-fill',
      info:    'bi-info-circle-fill'
    };

    const toast = document.createElement('div');
    toast.className = 'pharma-toast toast-' + type + ' mb-2';
    toast.innerHTML =
      '<i class="bi ' + (icons[type] || icons.info) + ' toast-icon"></i>' +
      '<div class="toast-msg">' + message + '</div>' +
      '<button class="toast-close" aria-label="Close">&times;</button>';

    toast.querySelector('.toast-close').addEventListener('click', function () {
      PharmaUI._dismissToast(toast);
    });

    container.appendChild(toast);

    const timer = setTimeout(function () {
      PharmaUI._dismissToast(toast);
    }, 4500);

    toast._timer = timer;
  };

  PharmaUI._dismissToast = function (toast) {
    clearTimeout(toast._timer);
    toast.classList.add('dismissing');
    setTimeout(function () {
      if (toast.parentNode) toast.parentNode.removeChild(toast);
    }, 320);
  };

  /* ============================================================
     7. Process PHP Flash Messages as Toasts
     ============================================================ */
  PharmaUI.processFlashMessages = function () {
    document.querySelectorAll('.alert.alert-success').forEach(function (el) {
      const text = el.innerText.replace(/×/g, '').trim();
      if (text) PharmaUI.toast(text, 'success');
      el.style.display = 'none';
    });
    document.querySelectorAll('.alert.alert-danger').forEach(function (el) {
      const text = el.innerText.replace(/×/g, '').trim();
      if (text) PharmaUI.toast(text, 'error');
      el.style.display = 'none';
    });
    document.querySelectorAll('.alert.alert-warning').forEach(function (el) {
      const text = el.innerText.replace(/×/g, '').trim();
      if (text) PharmaUI.toast(text, 'warning');
      // Keep warning alerts visible (they may be form errors)
    });
  };

  /* ============================================================
     8. Auto-dismiss Flash Alerts (as fallback — 4s)
     ============================================================ */
  PharmaUI.flashAutoDissmiss = function () {
    setTimeout(function () {
      document.querySelectorAll('.alert.alert-dismissible:not(.alert-danger):not(.alert-warning)').forEach(function (el) {
        el.style.transition = 'opacity 0.4s ease';
        el.style.opacity = '0';
        setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 420);
      });
    }, 4000);
  };

  /* ============================================================
     9. Confirm Delete Modal (styled, not browser confirm())
     Usage: <a href="..." data-confirm="Are you sure?" data-confirm-url="delete.php?id=1">Delete</a>
            or <button data-confirm="..." data-confirm-form="formId">Delete</button>
     ============================================================ */
  PharmaUI.confirmDelete = {
    // Presets per data-confirm-type so the same modal can be reused for
    // destructive deletes AND for non-destructive confirmations like
    // "Sign out?" without ever saying "Delete this record?" for those.
    presets: {
      delete: {
        icon: '\uD83D\uDDD1\uFE0F', title: 'Delete this record?',
        btnClass: 'btn-danger', btnIcon: 'bi bi-trash', btnLabel: 'Delete'
      },
      logout: {
        icon: '\uD83D\uDC4B', title: 'Sign out?',
        btnClass: 'btn-primary', btnIcon: 'bi bi-box-arrow-left', btnLabel: 'Sign Out'
      },
      confirm: {
        icon: '\u2753', title: 'Please confirm',
        btnClass: 'btn-primary', btnIcon: 'bi bi-check-circle', btnLabel: 'Confirm'
      }
    },

    init: function () {
      document.addEventListener('click', function (e) {
        const el = e.target.closest('[data-confirm]');
        if (!el) return;
        e.preventDefault();
        const msg = el.getAttribute('data-confirm') || 'This action cannot be undone.';
        const url = el.getAttribute('href') || el.getAttribute('data-confirm-url');
        const formId = el.getAttribute('data-confirm-form');
        const type = el.getAttribute('data-confirm-type') || 'delete';

        PharmaUI.confirmDelete.show(msg, function () {
          if (formId) {
            const form = document.getElementById(formId);
            if (form) form.submit();
          } else if (url) {
            window.location.href = url;
          }
        }, type);
      });
    },

    show: function (msg, onConfirm, type) {
      const modal   = document.getElementById('confirmModal');
      const iconEl  = document.getElementById('confirmModalIcon');
      const titleEl = document.getElementById('confirmModalTitle');
      const textEl  = document.getElementById('confirmModalText');
      const btn     = document.getElementById('confirmModalBtn');
      if (!modal || !btn) {
        if (confirm(msg)) onConfirm();
        return;
      }
      const preset = PharmaUI.confirmDelete.presets[type] || PharmaUI.confirmDelete.presets.delete;
      if (iconEl)  iconEl.textContent = preset.icon;
      if (titleEl) titleEl.textContent = preset.title;
      if (textEl)  textEl.textContent = msg;
      btn.className = 'btn rounded-3 px-4 ' + preset.btnClass;
      btn.innerHTML = '<i class="' + preset.btnIcon + ' me-1"></i>' + preset.btnLabel;

      const bsModal = bootstrap.Modal.getOrCreateInstance(modal);
      bsModal.show();
      const newBtn = btn.cloneNode(true);
      btn.parentNode.replaceChild(newBtn, btn);
      newBtn.addEventListener('click', function () {
        bsModal.hide();
        onConfirm();
      });
    }
  };

  /* ============================================================
     10. Form Validation — Shake Invalid Fields
     ============================================================ */
  PharmaUI.formValidation = {
    init: function () {
      document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
          const invalids = form.querySelectorAll(':invalid, .is-invalid');
          if (invalids.length > 0) {
            e.preventDefault();
            invalids.forEach(function (field) {
              field.classList.remove('shake');
              void field.offsetWidth; // reflow
              field.classList.add('shake');
              setTimeout(function () { field.classList.remove('shake'); }, 400);
            });
            invalids[0].focus();
          }
        });
      });
    }
  };

  /* ============================================================
     11. Category Card Checkboxes
     ============================================================ */
  PharmaUI.categoryCards = {
    init: function () {
      document.querySelectorAll('.category-card').forEach(function (card) {
        const cb = card.querySelector('input[type="checkbox"]');
        if (!cb) return;
        if (cb.checked) card.classList.add('selected');

        card.addEventListener('click', function (e) {
          if (e.target === cb) return;
          cb.checked = !cb.checked;
          cb.dispatchEvent(new Event('change'));
        });

        cb.addEventListener('change', function () {
          card.classList.toggle('selected', cb.checked);
        });
      });
    }
  };

  /* ============================================================
     12. Invoice Line Items — Dynamic Rows + Totals
     ============================================================ */
  PharmaUI.invoice = {
    init: function () {
      const tbody = document.getElementById('invoiceLineItems');
      if (!tbody) return;

      this.recalc();

      document.querySelectorAll('.add-line-btn').forEach(function (btn) {
        btn.addEventListener('click', function () { PharmaUI.invoice.addRow(); });
      });

      tbody.addEventListener('input', function (e) {
        if (e.target.matches('.line-qty, .line-price, .line-vat')) {
          PharmaUI.invoice.updateRow(e.target.closest('tr'));
          PharmaUI.invoice.recalc();
        }
      });

      tbody.addEventListener('click', function (e) {
        if (e.target.closest('.remove-line-btn')) {
          const row = e.target.closest('tr');
          if (tbody.querySelectorAll('tr').length > 1) {
            row.style.opacity = '0';
            row.style.transition = 'opacity 0.2s';
            setTimeout(function () { row.parentNode.removeChild(row); PharmaUI.invoice.recalc(); }, 210);
          }
        }
      });
    },

    rowIndex: 100,

    addRow: function () {
      const tbody = document.getElementById('invoiceLineItems');
      if (!tbody) return;
      const idx = ++this.rowIndex;
      const tr = document.createElement('tr');
      tr.innerHTML =
        '<td><input type="text" name="items[' + idx + '][description]" class="form-control form-control-sm" placeholder="Item description" required></td>' +
        '<td><input type="number" name="items[' + idx + '][quantity]"  class="form-control form-control-sm line-qty" value="1" min="0.01" step="0.01"></td>' +
        '<td><input type="number" name="items[' + idx + '][unit_price]" class="form-control form-control-sm line-price" value="0.00" min="0" step="0.01"></td>' +
        '<td><input type="number" name="items[' + idx + '][vat_rate]"  class="form-control form-control-sm line-vat"  value="20" min="0" max="100" step="0.01"></td>' +
        '<td class="line-total fw-semibold text-end">£0.00</td>' +
        '<td><button type="button" class="btn btn-sm btn-outline-danger remove-line-btn"><i class="bi bi-trash"></i></button></td>';
      tr.style.opacity = '0';
      tbody.appendChild(tr);
      requestAnimationFrame(function () {
        tr.style.transition = 'opacity 0.2s';
        tr.style.opacity = '1';
        tr.querySelector('input').focus();
      });
      this.recalc();
    },

    updateRow: function (tr) {
      if (!tr) return;
      const qty   = parseFloat(tr.querySelector('.line-qty')?.value)   || 0;
      const price = parseFloat(tr.querySelector('.line-price')?.value) || 0;
      const vat   = parseFloat(tr.querySelector('.line-vat')?.value)   || 0;
      const total = qty * price * (1 + vat / 100);
      const cell  = tr.querySelector('.line-total');
      if (cell) cell.textContent = '£' + total.toFixed(2);
    },

    recalc: function () {
      const tbody = document.getElementById('invoiceLineItems');
      if (!tbody) return;

      let subtotal = 0, vatTotal = 0;

      tbody.querySelectorAll('tr').forEach(function (tr) {
        const qty   = parseFloat(tr.querySelector('.line-qty')?.value)   || 0;
        const price = parseFloat(tr.querySelector('.line-price')?.value) || 0;
        const vat   = parseFloat(tr.querySelector('.line-vat')?.value)   || 0;
        const net   = qty * price;
        const vatAmt= net * (vat / 100);
        subtotal += net;
        vatTotal += vatAmt;
        const cell = tr.querySelector('.line-total');
        if (cell) cell.textContent = '£' + (net + vatAmt).toFixed(2);
      });

      const grand = subtotal + vatTotal;
      const el = function (id, val) {
        const e = document.getElementById(id);
        if (e) e.textContent = '£' + val.toFixed(2);
        const inp = document.querySelector('[name="' + id + '"]');
        if (inp) inp.value = val.toFixed(2);
      };
      el('invoiceSubtotal', subtotal);
      el('invoiceVatTotal', vatTotal);
      el('invoiceGrandTotal', grand);
    }
  };

  /* ============================================================
     13. "Same As Registered" Address Copy
     ============================================================ */
  PharmaUI.addressCopy = {
    init: function () {
      const chk = document.getElementById('sameAsRegistered');
      const tgt = document.getElementById('tradingAddressField');
      const src = document.querySelector('textarea[name="registered_address"]');
      if (!chk || !tgt || !src) return;

      function sync() {
        if (chk.checked) {
          tgt.value    = src.value;
          tgt.readOnly = true;
          tgt.style.background = 'var(--surface)';
        } else {
          tgt.readOnly = false;
          tgt.style.background = '';
        }
      }

      chk.addEventListener('change', sync);
      src.addEventListener('input', function () { if (chk.checked) tgt.value = src.value; });
    }
  };

  /* ============================================================
     14. Auto-generate Slug from Name Input
     ============================================================ */
  PharmaUI.slug = {
    init: function () {
      const nameInput = document.getElementById('categoryName') || document.querySelector('[data-slug-source]');
      const slugInput = document.getElementById('categorySlug') || document.querySelector('[data-slug-target]');
      if (!nameInput || !slugInput) return;

      nameInput.addEventListener('input', function () {
        if (!slugInput.dataset.manualEdit) {
          slugInput.value = PharmaUI.slug.make(nameInput.value);
        }
      });

      slugInput.addEventListener('input', function () {
        slugInput.dataset.manualEdit = '1';
      });
    },

    make: function (str) {
      return str.toLowerCase()
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-+|-+$/g, '');
    }
  };

  /* ============================================================
     15. Compliance Score Progress Bars
     ============================================================ */
  PharmaUI.compliance = {
    init: function () {
      document.querySelectorAll('[data-compliance-score]').forEach(function (el) {
        const score = parseFloat(el.getAttribute('data-compliance-score')) || 0;
        const bar   = el.querySelector('.compliance-bar');
        if (!bar) return;
        bar.style.width = '0%';
        setTimeout(function () {
          bar.style.width = Math.min(100, score) + '%';
        }, 200);
        if (score >= 70)      bar.classList.add('score-high');
        else if (score >= 40) bar.classList.add('score-medium');
        else                  bar.classList.add('score-low');
      });

      // Animate any progress bars with data-target
      document.querySelectorAll('[data-progress-to]').forEach(function (bar) {
        const pct = parseFloat(bar.getAttribute('data-progress-to')) || 0;
        bar.style.width = '0%';
        setTimeout(function () { bar.style.width = pct + '%'; }, 150);
      });
    }
  };

  /* ============================================================
     16. CAPA Section Toggle
     ============================================================ */
  PharmaUI.capaToggle = {
    init: function () {
      const chk  = document.getElementById('capaRequired');
      const wrap = document.getElementById('capaSection');
      if (!chk || !wrap) return;

      function toggle() {
        wrap.style.display = chk.checked ? 'block' : 'none';
        if (chk.checked) wrap.querySelectorAll('input,textarea,select').forEach(function (el) { el.removeAttribute('disabled'); });
        else             wrap.querySelectorAll('input,textarea,select').forEach(function (el) { el.setAttribute('disabled', true); });
      }

      chk.addEventListener('change', toggle);
      toggle();
    }
  };

  /* ============================================================
     17. Follow-up Section Toggle
     ============================================================ */
  PharmaUI.followUpToggle = {
    init: function () {
      const chk  = document.getElementById('followUpRequired');
      const wrap = document.getElementById('followUpSection');
      if (!chk || !wrap) return;

      function toggle() {
        wrap.style.display = chk.checked ? 'block' : 'none';
      }
      chk.addEventListener('change', toggle);
      toggle();
    }
  };

  /* ============================================================
     18. KPI Counter Animation (count up from 0)
     ============================================================ */
  PharmaUI.kpiCounters = {
    init: function () {
      const counters = document.querySelectorAll('[data-counter]');
      if (!counters.length) return;

      const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          const el = entry.target;
          if (el._counted) return;
          el._counted = true;
          observer.unobserve(el);

          const target   = parseFloat(el.getAttribute('data-counter')) || 0;
          const prefix   = el.getAttribute('data-counter-prefix') || '';
          const suffix   = el.getAttribute('data-counter-suffix') || '';
          const decimals = (String(target).split('.')[1] || '').length;
          const duration = 900;
          const start    = performance.now();

          function step(now) {
            const elapsed  = now - start;
            const progress = Math.min(elapsed / duration, 1);
            const eased    = 1 - Math.pow(1 - progress, 3);
            const current  = target * eased;
            el.textContent = prefix + current.toFixed(decimals) + suffix;
            if (progress < 1) requestAnimationFrame(step);
          }
          requestAnimationFrame(step);
        });
      }, { threshold: 0.3 });

      counters.forEach(function (el) { observer.observe(el); });
    }
  };

  /* ============================================================
     19. Table Sort — click <th data-sort="col">
     ============================================================ */
  PharmaUI.tables = {
    initSort: function () {
      document.querySelectorAll('table.sortable-table, table[data-sortable]').forEach(function (table) {
        const headers = table.querySelectorAll('thead th[data-sort]');

        headers.forEach(function (th) {
          th.style.cursor = 'pointer';
          th.title = 'Click to sort';

          th.addEventListener('click', function () {
            const tbody = table.querySelector('tbody');
            if (!tbody) return;
            const asc   = !th.classList.contains('sorted-asc');
            const idx   = Array.from(th.parentNode.children).indexOf(th);

            headers.forEach(function (h) { h.classList.remove('sorted-asc', 'sorted-desc'); });
            th.classList.add(asc ? 'sorted-asc' : 'sorted-desc');

            const rows = Array.from(tbody.querySelectorAll('tr'));
            rows.sort(function (a, b) {
              const va = (a.cells[idx] ? a.cells[idx].innerText : '').trim();
              const vb = (b.cells[idx] ? b.cells[idx].innerText : '').trim();
              const na = parseFloat(va.replace(/[^0-9.-]/g, ''));
              const nb = parseFloat(vb.replace(/[^0-9.-]/g, ''));
              let cmp;
              if (!isNaN(na) && !isNaN(nb)) cmp = na - nb;
              else cmp = va.localeCompare(vb, 'en-GB', { sensitivity: 'base' });
              return asc ? cmp : -cmp;
            });
            rows.forEach(function (r) { tbody.appendChild(r); });
          });
        });
      });
    }
  };

  /* ============================================================
     20. Licence Expiry Days Countdown
     ============================================================ */
  PharmaUI.licenceDays = {
    init: function () {
      document.querySelectorAll('[data-expiry-date]').forEach(function (el) {
        const dateStr = el.getAttribute('data-expiry-date');
        if (!dateStr) return;
        const expiry = new Date(dateStr);
        const now    = new Date();
        const diff   = Math.ceil((expiry - now) / (1000 * 60 * 60 * 24));
        const badge  = el.querySelector('.expiry-badge') || el;

        if (diff < 0) {
          badge.textContent = 'EXPIRED';
          badge.className = badge.className.replace(/bg-\w+/g, '') + ' badge bg-danger';
        } else if (diff <= 30) {
          badge.textContent = diff + ' days left';
          badge.className = badge.className.replace(/bg-\w+/g, '') + ' badge bg-warning text-dark';
          if (diff <= 7) badge.className = badge.className.replace(/bg-warning text-dark/g, 'bg-danger');
        } else if (diff <= 90) {
          badge.textContent = diff + ' days left';
          badge.className = badge.className.replace(/bg-\w+/g, '') + ' badge bg-info';
        } else {
          badge.textContent = diff + ' days left';
          badge.className = badge.className.replace(/bg-\w+/g, '') + ' badge bg-success';
        }
      });
    }
  };

  /* ============================================================
     21. Print Function
     ============================================================ */
  PharmaUI.print = function () {
    window.print();
  };

  /* ============================================================
     22. Avatar Initials Generator
     Returns colored initials HTML avatar
     ============================================================ */
  PharmaUI.avatar = function (name, size) {
    size = size || 36;
    if (!name) name = 'U';
    const initials = name.trim().split(/\s+/).map(function (w) { return w[0]; }).join('').substr(0, 2).toUpperCase();
    const colors   = ['#1E3A5F','#00C896','#E74C3C','#F39C12','#8E44AD','#2980B9'];
    let hash       = 0;
    for (let i = 0; i < name.length; i++) hash = name.charCodeAt(i) + ((hash << 5) - hash);
    const color = colors[Math.abs(hash) % colors.length];
    return '<div class="user-avatar" style="width:' + size + 'px;height:' + size + 'px;background:' + color + ';font-size:' + (size * 0.38) + 'px">' + initials + '</div>';
  };

  /* ============================================================
     23. Date Picker Enhancement — min/max relative to invoice_date
     ============================================================ */
  PharmaUI.datePicker = {
    init: function () {
      const invoiceDate = document.querySelector('[name="invoice_date"]');
      const dueDate     = document.querySelector('[name="due_date"]');
      if (!invoiceDate || !dueDate) return;

      function update() {
        if (invoiceDate.value) {
          dueDate.min = invoiceDate.value;
          if (dueDate.value && dueDate.value < invoiceDate.value) {
            dueDate.value = invoiceDate.value;
          }
        }
      }
      invoiceDate.addEventListener('change', update);
      update();
    }
  };

  /* ============================================================
     24. Bank Sort Code Formatter — XX-XX-XX
     ============================================================ */
  PharmaUI.sortCode = {
    init: function () {
      const input = document.querySelector('[name="bank_sort_code"]');
      if (!input) return;

      input.addEventListener('input', function (e) {
        let val = input.value.replace(/[^0-9]/g, '').substr(0, 6);
        const parts = [];
        for (let i = 0; i < val.length; i += 2) parts.push(val.substr(i, 2));
        input.value = parts.join('-');
      });

      input.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace') {
          const val = input.value;
          if (val.slice(-1) === '-') {
            e.preventDefault();
            input.value = val.slice(0, -2);
          }
        }
      });
    }
  };

  /* ============================================================
     25. VAT Number Formatter — GB + 9 digits
     ============================================================ */
  PharmaUI.vatNumber = {
    init: function () {
      const input = document.querySelector('[name="vat_number"]');
      if (!input) return;

      input.addEventListener('blur', function () {
        let val = input.value.trim().toUpperCase();
        if (val && !val.startsWith('GB') && /^\d{9}$/.test(val.replace(/\s/g, ''))) {
          input.value = 'GB' + val.replace(/\s/g, '');
        }
      });

      input.placeholder = 'GB123456789';
    }
  };

  /* ============================================================
     26. NHS Framework Ref Toggle
     ============================================================ */
  PharmaUI.nhsToggle = {
    init: function () {
      const chk  = document.getElementById('nhsSupplierCheck');
      const wrap = document.getElementById('nhsFrameworkWrap');
      if (!chk || !wrap) return;

      function toggle() {
        wrap.style.display = chk.checked ? 'block' : 'none';
      }
      chk.addEventListener('change', toggle);
      toggle();
    }
  };

  /* ============================================================
     27. Dark Mode Toggle
     ============================================================ */
  PharmaUI.darkMode = {
    init: function () {
      const btn  = document.getElementById('darkModeToggle');
      const html = document.documentElement;

      // Restore preference
      if (localStorage.getItem('pharma-theme') === 'dark') {
        html.setAttribute('data-theme', 'dark');
        PharmaUI.darkMode.updateIcon(true);
      }

      if (!btn) return;

      btn.addEventListener('click', function () {
        const isDark = html.getAttribute('data-theme') === 'dark';
        html.setAttribute('data-theme', isDark ? 'light' : 'dark');
        localStorage.setItem('pharma-theme', isDark ? 'light' : 'dark');
        PharmaUI.darkMode.updateIcon(!isDark);
      });
    },

    updateIcon: function (dark) {
      const icon = document.querySelector('#darkModeToggle i');
      if (!icon) return;
      icon.className = dark ? 'bi bi-sun' : 'bi bi-moon-stars';
    }
  };

  /* ============================================================
     27b. Global Search — live typeahead (pages + records)
     ============================================================ */
  PharmaUI.globalSearch = {
    navItems: [],
    debounceTimer: null,
    activeIndex: -1,
    currentItems: [],
    abortCtrl: null,

    init: function () {
      const base = document.body.getAttribute('data-app-base') || '';
      this.baseUrl = base.replace(/\/$/, '');
      this.collectNavItems();
      this.wireInstance({
        input: document.getElementById('globalSearchInput'),
        dropdown: document.getElementById('globalSearchDropdown'),
        form: document.getElementById('globalSearchForm'),
      });
      this.wireInstance({
        input: document.getElementById('mobileSearchInput'),
        dropdown: document.getElementById('mobileSearchDropdown'),
        form: document.getElementById('mobileSearchForm'),
      });
      this.wireInstance({
        input: document.getElementById('searchPageInput'),
        dropdown: document.getElementById('searchPageDropdown'),
        form: document.querySelector('.global-search-page-form'),
      });

      const mobileToggle = document.getElementById('mobileSearchToggle');
      const mobilePanel = document.getElementById('mobileSearchPanel');
      const mobileClose = document.getElementById('mobileSearchClose');
      if (mobileToggle && mobilePanel) {
        mobileToggle.addEventListener('click', function () {
          const open = mobilePanel.hasAttribute('hidden');
          if (open) {
            mobilePanel.removeAttribute('hidden');
            const inp = document.getElementById('mobileSearchInput');
            if (inp) inp.focus();
          } else {
            mobilePanel.setAttribute('hidden', '');
          }
        });
      }
      if (mobileClose && mobilePanel) {
        mobileClose.addEventListener('click', function () {
          mobilePanel.setAttribute('hidden', '');
        });
      }
    },

    collectNavItems: function () {
      const seen = new Set();
      this.navItems = [];
      document.querySelectorAll('#sidebarNav a.nav-item[href]').forEach(function (a) {
        const title = (a.querySelector('span')?.textContent || a.textContent || '').trim();
        const href = a.getAttribute('href') || '';
        if (!title || !href || seen.has(href)) return;
        seen.add(href);
        PharmaUI.globalSearch.navItems.push({ type: 'page', title: title, summary: 'Open page', url: href });
      });
    },

    wireInstance: function (cfg) {
      const self = this;
      const input = cfg.input;
      const dropdown = cfg.dropdown;
      const form = cfg.form;
      if (!input || !dropdown || !form) return;

      input.addEventListener('input', function () {
        self.queueSearch(input, dropdown);
      });

      input.addEventListener('focus', function () {
        if (input.value.trim()) self.queueSearch(input, dropdown, true);
      });

      input.addEventListener('keydown', function (e) {
        self.onKeydown(e, input, dropdown, form);
      });

      form.addEventListener('submit', function () {
        dropdown.setAttribute('hidden', '');
        input.setAttribute('aria-expanded', 'false');
      });

      document.addEventListener('click', function (e) {
        if (!dropdown.contains(e.target) && e.target !== input && !input.contains(e.target)) {
          dropdown.setAttribute('hidden', '');
          input.setAttribute('aria-expanded', 'false');
        }
      });
    },

    queueSearch: function (input, dropdown, immediate) {
      const self = this;
      clearTimeout(self.debounceTimer);
      const q = input.value.trim();
      if (!q) {
        dropdown.setAttribute('hidden', '');
        input.setAttribute('aria-expanded', 'false');
        return;
      }
      self.debounceTimer = setTimeout(function () {
        self.runSearch(q, input, dropdown);
      }, immediate ? 0 : 180);
    },

    filterNav: function (q) {
      const needle = q.toLowerCase();
      return this.navItems.filter(function (item) {
        return item.title.toLowerCase().includes(needle);
      }).slice(0, 6);
    },

    runSearch: function (q, input, dropdown) {
      const self = this;
      const pages = self.filterNav(q);

      if (self.abortCtrl) self.abortCtrl.abort();
      self.abortCtrl = new AbortController();

      fetch(self.baseUrl + '/search/suggest?q=' + encodeURIComponent(q), {
        signal: self.abortCtrl.signal,
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      })
        .then(function (r) { return r.ok ? r.json() : []; })
        .then(function (records) {
          const recordItems = (records || []).map(function (r) {
            return {
              type: 'record',
              title: r.title || '',
              summary: r.summary || '',
              module_label: r.module_label || r.module || '',
              url: r.url || '',
              reference: r.reference || '',
            };
          });
          self.renderDropdown(pages, recordItems, q, input, dropdown);
        })
        .catch(function (err) {
          if (err.name === 'AbortError') return;
          self.renderDropdown(pages, [], q, input, dropdown);
        });
    },

    renderDropdown: function (pages, records, q, input, dropdown) {
      const self = this;
      self.currentItems = pages.concat(records);
      self.activeIndex = -1;

      if (!self.currentItems.length) {
        dropdown.innerHTML = '<div class="global-search-empty">No matches for <strong>' + self.escapeHtml(q) + '</strong></div>';
        dropdown.removeAttribute('hidden');
        input.setAttribute('aria-expanded', 'true');
        return;
      }

      let html = '';
      if (pages.length) {
        html += '<div class="global-search-section">Pages</div>';
        pages.forEach(function (item, i) {
          html += self.itemHtml(item, i);
        });
      }
      if (records.length) {
        html += '<div class="global-search-section">Records</div>';
        records.forEach(function (item, i) {
          html += self.itemHtml(item, pages.length + i);
        });
      }
      html += '<div class="global-search-footer">Press <kbd>Enter</kbd> for full results · <kbd>↑↓</kbd> to navigate</div>';

      dropdown.innerHTML = html;
      dropdown.removeAttribute('hidden');
      input.setAttribute('aria-expanded', 'true');

      dropdown.querySelectorAll('[data-search-index]').forEach(function (el) {
        el.addEventListener('mousedown', function (e) {
          e.preventDefault();
          const idx = parseInt(el.getAttribute('data-search-index'), 10);
          self.goToItem(idx);
        });
      });
    },

    /**
     * Resolve a search suggestion URL against the app subfolder base once.
     * Page nav hrefs already include baseUrl; record urls are root-relative
     * (e.g. /customer/5) and need the base prepended exactly once.
     */
    resolveAppUrl: function (url) {
      url = String(url == null ? '' : url);
      if (!url) {
        return url;
      }
      if (/^https?:\/\//i.test(url)) {
        return url;
      }
      var base = String(this.baseUrl || '').replace(/\/$/, '');
      if (base && (url === base || url === base + '/' || url.indexOf(base + '/') === 0)) {
        return url;
      }
      if (url.charAt(0) === '/') {
        return base + url;
      }
      return (base ? base + '/' : '') + url;
    },

    itemHtml: function (item, index) {
      const badge = item.type === 'page'
        ? '<span class="badge bg-secondary">Page</span>'
        : '<span class="badge bg-primary">' + this.escapeHtml(item.module_label || 'Record') + '</span>';
      const sub = item.reference
        ? this.escapeHtml(item.reference)
        : this.escapeHtml(item.summary || '');
      const url = this.resolveAppUrl(item.url);
      return '<a href="' + this.escapeHtml(url) + '" class="global-search-item" role="option" data-search-index="' + index + '">' +
        '<div class="global-search-item-title">' + badge + ' <span>' + this.escapeHtml(item.title) + '</span></div>' +
        '<div class="global-search-item-sub">' + sub + '</div></a>';
    },

    onKeydown: function (e, input, dropdown, form) {
      const self = this;
      if (!self.currentItems.length || dropdown.hasAttribute('hidden')) return;

      if (e.key === 'ArrowDown') {
        e.preventDefault();
        self.activeIndex = Math.min(self.activeIndex + 1, self.currentItems.length - 1);
        self.highlight(dropdown);
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        self.activeIndex = Math.max(self.activeIndex - 1, 0);
        self.highlight(dropdown);
      } else if (e.key === 'Enter' && self.activeIndex >= 0) {
        e.preventDefault();
        self.goToItem(self.activeIndex);
      } else if (e.key === 'Escape') {
        dropdown.setAttribute('hidden', '');
        input.setAttribute('aria-expanded', 'false');
      }
    },

    highlight: function (dropdown) {
      dropdown.querySelectorAll('.global-search-item').forEach(function (el, i) {
        el.classList.toggle('active', i === PharmaUI.globalSearch.activeIndex);
      });
    },

    goToItem: function (index) {
      const item = this.currentItems[index];
      if (!item) return;
      window.location.href = this.resolveAppUrl(item.url);
    },

    escapeHtml: function (str) {
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    },
  };

  /* ============================================================
     27b. Payment terms — defaults and due-date calculation
     ============================================================ */
  PharmaUI.paymentTerms = {
    init: function () {
      document.querySelectorAll('form').forEach(function (form) {
        var terms = form.querySelector('.payment-terms-select');
        var invoiceDate = form.querySelector('[name="invoice_date"], [name="order_date"]');
        var dueDate = form.querySelector('[name="due_date"], [name="payment_due_date"]');
        if (!terms || !invoiceDate || !dueDate) return;

        function calculate() {
          var option = terms.options[terms.selectedIndex];
          if (!option || terms.value === 'custom') {
            dueDate.readOnly = false;
            dueDate.classList.remove('field-locked');
            return;
          }
          dueDate.readOnly = true;
          dueDate.classList.add('field-locked');
          if (!invoiceDate.value) return;
          var base = new Date(invoiceDate.value + 'T12:00:00');
          base.setDate(base.getDate() + (parseInt(option.dataset.days, 10) || 0));
          dueDate.value = base.toISOString().slice(0, 10);
        }
        terms.addEventListener('change', calculate);
        invoiceDate.addEventListener('change', calculate);

        var partner = form.querySelector('#customerInvoiceCustomer, #supplierInvoiceSupplier, #customerSelect, #purchaseSupplierSelect');
        if (partner && partner.tagName === 'SELECT') {
          partner.addEventListener('change', function () {
            var selected = partner.options[partner.selectedIndex];
            if (selected && selected.dataset.paymentTerms) {
              terms.value = selected.dataset.paymentTerms;
              calculate();
            }
          });
        }

        // Typeahead partners (lookup_picker) emit payment_terms_code on pick
        form.querySelectorAll('[data-lookup-picker][data-lookup-type="customer"], [data-lookup-picker][data-lookup-type="supplier"]').forEach(function (root) {
          root.addEventListener('lookup:selected', function (ev) {
            var code = ev.detail && (ev.detail.payment_terms_code || ev.detail.default_payment_terms_code);
            if (code) {
              terms.value = code;
              calculate();
            }
          });
        });
        calculate();
      });
    },
  };

  /* ============================================================
     27d. Portal-wide lookup typeahead (product / batch / customer / supplier)
     Usage: partials/lookup_picker.php → [data-lookup-picker]
     ============================================================ */
  PharmaUI.lookupPicker = {
    init: function () {
      var self = this;
      self.baseUrl = (document.body.getAttribute('data-app-base') || '').replace(/\/$/, '');
      document.querySelectorAll('[data-lookup-picker]').forEach(function (el) {
        self.bind(el);
      });
    },

    bind: function (root) {
      if (root.dataset.lookupBound === '1') return;
      root.dataset.lookupBound = '1';

      var self = this;
      var input = root.querySelector('.lookup-search-input');
      var hidden = root.querySelector('input.lookup-value-input[type="hidden"]');
      var dropdown = root.querySelector('.lookup-picker-dropdown');
      if (!input || !dropdown) return;

      var valueMode = root.getAttribute('data-value-mode') || 'id';
      var suggestUrl = root.getAttribute('data-suggest-url') || '';
      var filterSel = root.getAttribute('data-filter-selector') || '';
      var timer = null;
      var abortCtrl = null;
      var items = [];
      var active = -1;
      var open = false;
      var requestSeq = 0;

      function close() {
        open = false;
        dropdown.hidden = true;
        dropdown.innerHTML = '';
        input.setAttribute('aria-expanded', 'false');
        items = [];
        active = -1;
      }

      function setActive(i) {
        active = i;
        dropdown.querySelectorAll('.lookup-picker-option').forEach(function (el, idx) {
          el.classList.toggle('active', idx === i);
          el.setAttribute('aria-selected', idx === i ? 'true' : 'false');
        });
      }

      function pick(item) {
        if (!item) return;
        if (valueMode === 'id' && hidden) {
          hidden.value = item.value != null ? String(item.value) : String(item.id);
          input.value = item.label || item.batch_number || '';
          input.dataset.selectedLabel = input.value;
        } else if (valueMode === 'label') {
          // Prefer human batch_number / label for text fields like batch_number=
          input.value = item.batch_number || item.label || (item.value != null ? String(item.value) : '');
          if (hidden && hidden !== input) hidden.value = input.value;
        } else {
          input.value = item.value != null ? String(item.value) : (item.label || '');
          if (hidden && hidden !== input) hidden.value = input.value;
        }
        if (item.product_id) {
          var prodRoot = document.querySelector('[data-lookup-picker][data-lookup-type="product"]');
          if (prodRoot) {
            var ph = prodRoot.querySelector('input.lookup-value-input[type="hidden"]');
            var pi = prodRoot.querySelector('.lookup-search-input');
            if (ph && !ph.value) {
              ph.value = String(item.product_id);
              if (pi) pi.value = item.product_name || ('Product #' + item.product_id);
            }
          }
        }
        root.dispatchEvent(new CustomEvent('lookup:selected', { bubbles: true, detail: item }));
        close();
      }

      function render(list, seq) {
        if (seq !== requestSeq) return;
        items = Array.isArray(list) ? list : [];
        if (!items.length) {
          dropdown.innerHTML = '<div class="product-picker-empty" role="status">No matches</div>';
          dropdown.hidden = false;
          open = true;
          input.setAttribute('aria-expanded', 'true');
          return;
        }
        dropdown.innerHTML = items.map(function (it, i) {
          return '<button type="button" role="option" class="lookup-picker-option product-picker-option' + (i === 0 ? ' active' : '') + '" data-idx="' + i + '" tabindex="-1">' +
            '<strong>' + self.esc(it.label || '') + '</strong>' +
            (it.sub ? '<span class="text-muted">' + self.esc(it.sub) + '</span>' : '') +
            '</button>';
        }).join('');
        dropdown.hidden = false;
        open = true;
        input.setAttribute('aria-expanded', 'true');
        setActive(0);
      }

      function filterParams() {
        var extra = '';
        if (filterSel) {
          var el = document.querySelector(filterSel);
          if (el) {
            var v = el.value || '';
            if (v) extra += '&product_id=' + encodeURIComponent(v);
          }
        }
        return extra;
      }

      function search(q) {
        if (abortCtrl) abortCtrl.abort();
        if (!q || q.length < 1) { close(); return; }
        abortCtrl = new AbortController();
        var seq = ++requestSeq;
        var url = suggestUrl + (suggestUrl.indexOf('?') >= 0 ? '&' : '?') + 'q=' + encodeURIComponent(q) + filterParams();
        fetch(url, { signal: abortCtrl.signal, headers: { 'Accept': 'application/json' } })
          .then(function (r) { return r.ok ? r.json() : []; })
          .then(function (list) { render(list, seq); })
          .catch(function (err) {
            if (err.name !== 'AbortError') close();
          });
      }

      input.addEventListener('input', function () {
        if (valueMode === 'id' && hidden) {
          hidden.value = '';
          delete input.dataset.selectedLabel;
        }
        clearTimeout(timer);
        timer = setTimeout(function () { search(input.value.trim()); }, 160);
      });

      input.addEventListener('focus', function () {
        if (input.value.trim().length >= 1) search(input.value.trim());
      });

      input.addEventListener('keydown', function (e) {
        if (e.isComposing) return;
        if (e.key === 'ArrowDown' && items.length) {
          e.preventDefault();
          setActive(Math.min(active + 1, items.length - 1));
        } else if (e.key === 'ArrowUp' && items.length) {
          e.preventDefault();
          setActive(Math.max(active - 1, 0));
        } else if (e.key === 'Enter') {
          if (open && active >= 0 && items[active]) {
            e.preventDefault();
            pick(items[active]);
          } else if (open && items.length === 1) {
            e.preventDefault();
            pick(items[0]);
          }
        } else if (e.key === 'Escape') {
          close();
        }
      });

      dropdown.addEventListener('mousedown', function (e) {
        var btn = e.target.closest('.lookup-picker-option');
        if (!btn) return;
        e.preventDefault();
        var idx = parseInt(btn.getAttribute('data-idx'), 10);
        if (!isNaN(idx) && items[idx]) pick(items[idx]);
      });

      document.addEventListener('click', function (e) {
        if (!root.contains(e.target)) close();
      });

      // Form submit: for id-mode, require a picked value when input is required
      var form = root.closest('form');
      if (form && valueMode === 'id' && hidden) {
        form.addEventListener('submit', function (e) {
          if (input.hasAttribute('required') && !hidden.value) {
            e.preventDefault();
            input.classList.add('is-invalid');
            input.focus();
            if (!root.querySelector('.lookup-pick-hint')) {
              var hint = document.createElement('div');
              hint.className = 'invalid-feedback d-block lookup-pick-hint';
              hint.textContent = 'Please select a match from the list below as you type.';
              root.appendChild(hint);
            }
          }
        });
      }
    },

    esc: function (s) {
      return String(s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    },
  };

  /* ============================================================
     27e. Live suggest on list/filter search boxes (type → pick)
     Auto-wires .filter-bar input[name=q]; also [data-live-suggest]
     ============================================================ */
  PharmaUI.liveSuggest = {
    PATH_MAP: [
      { re: /\/customer(?:\/|$|\?)/i, type: 'customer', goto: '/customer/' },
      { re: /\/supplier(?:\/|$|\?)/i, type: 'supplier', goto: '/supplier/' },
      { re: /\/product(?:\/|$|\?)/i, type: 'product', goto: '/product/' },
      { re: /\/stock-batch(?:\/|$|\?)/i, type: 'batch', goto: '/stock-batch/' },
      { re: /\/qualification(?:\/|$|\?)/i, type: null, useSearch: true },
      { re: /\/sales-order(?:\/|$|\?)/i, type: null, useSearch: true },
      { re: /\/purchase-(?:order|request)(?:\/|$|\?)/i, type: null, useSearch: true },
      { re: /\/goods-receiv(?:e|ing)(?:\/|$|\?)/i, type: null, useSearch: true },
      { re: /\/dispatch(?:\/|$|\?)/i, type: null, useSearch: true },
      { re: /\/deliver(?:y|ies)(?:\/|$|\?)/i, type: null, useSearch: true },
      { re: /\/invoice(?:\/|$|\?)/i, type: null, useSearch: true },
      { re: /\/contract(?:\/|$|\?)/i, type: 'supplier', goto: '/supplier/', mode: 'fill' },
      { re: /\/recall(?:\/|$|\?)/i, type: null, useSearch: true },
      { re: /\/sop(?:\/|$|\?)/i, type: null, useSearch: true },
      { re: /\/capa(?:\/|$|\?)/i, type: null, useSearch: true },
      { re: /\/deviation(?:\/|$|\?)/i, type: null, useSearch: true },
      { re: /\/audit(?:\/|$|\?)/i, type: null, useSearch: true },
      { re: /\/historic-document(?:\/|$|\?)/i, type: null, useSearch: true },
      { re: /\/search(?:\/|$|\?)/i, type: null, useSearch: true },
    ],

    init: function () {
      var self = this;
      self.baseUrl = (document.body.getAttribute('data-app-base') || '').replace(/\/$/, '');
      document.querySelectorAll('[data-live-suggest], [data-live-suggest-url]').forEach(function (el) {
        self.bind(el, self.cfgFromEl(el));
      });
      document.querySelectorAll('.filter-bar input[name="q"], .portal-ui-filter-bar input[name="q"], input.filter-live-suggest').forEach(function (el) {
        if (el.closest('[data-lookup-picker]')) return;
        self.bind(el, self.cfgFromEl(el) || self.inferFromForm(el));
      });
    },

    cfgFromEl: function (el) {
      var type = el.getAttribute('data-live-suggest') || '';
      var url = el.getAttribute('data-live-suggest-url') || '';
      if (!type && !url) return null;
      return {
        type: type || null,
        suggestUrl: url || null,
        useSearch: !type && !url ? false : (!type && !!url),
        goto: el.getAttribute('data-goto-base') || '',
        mode: el.getAttribute('data-suggest-mode') || (el.getAttribute('data-goto-base') ? 'goto' : 'fill'),
      };
    },

    inferFromForm: function (el) {
      var form = el.closest('form');
      var action = ((form && form.getAttribute('action')) || window.location.pathname || '').replace(this.baseUrl, '');
      for (var i = 0; i < this.PATH_MAP.length; i++) {
        var m = this.PATH_MAP[i];
        if (m.re.test(action)) {
          return {
            type: m.type || null,
            useSearch: !!m.useSearch,
            goto: m.goto || '',
            mode: m.mode || (m.goto ? 'goto' : (m.useSearch ? 'goto' : 'fill')),
          };
        }
      }
      return { type: null, useSearch: true, goto: '', mode: 'goto' };
    },

    bind: function (input, cfg) {
      if (!input || !cfg || input.dataset.liveSuggestBound === '1') return;
      input.dataset.liveSuggestBound = '1';
      input.setAttribute('autocomplete', 'off');
      input.setAttribute('role', 'combobox');
      input.setAttribute('aria-autocomplete', 'list');

      var self = this;
      var wrap = input.closest('.input-group') || input.parentElement;
      if (wrap && !wrap.classList.contains('position-relative')) {
        wrap.classList.add('position-relative', 'live-suggest-wrap');
      }
      var dropdown = document.createElement('div');
      dropdown.className = 'live-suggest-dropdown product-picker-dropdown lookup-picker-dropdown';
      dropdown.setAttribute('role', 'listbox');
      dropdown.hidden = true;
      (wrap || input.parentElement).appendChild(dropdown);

      var timer = null;
      var abortCtrl = null;
      var items = [];
      var active = -1;
      var open = false;

      function suggestUrl(q) {
        if (cfg.suggestUrl) {
          return cfg.suggestUrl + (cfg.suggestUrl.indexOf('?') >= 0 ? '&' : '?') + 'q=' + encodeURIComponent(q);
        }
        if (cfg.useSearch || !cfg.type) {
          return self.baseUrl + '/search/suggest?q=' + encodeURIComponent(q);
        }
        return self.baseUrl + '/lookup/suggest?type=' + encodeURIComponent(cfg.type) + '&q=' + encodeURIComponent(q);
      }

      function normalize(list) {
        return (Array.isArray(list) ? list : []).map(function (it) {
          if (it.label || it.id != null) {
            return {
              label: it.label || it.title || '',
              sub: it.sub || it.summary || it.module_label || '',
              id: it.id,
              url: it.url || (cfg.goto && it.id != null ? self.baseUrl + cfg.goto + it.id : ''),
              value: it.value != null ? it.value : it.id,
              raw: it,
            };
          }
          return {
            label: it.title || it.reference || '',
            sub: (it.module_label ? it.module_label + ' · ' : '') + (it.summary || ''),
            id: null,
            url: it.url ? (it.url.indexOf('http') === 0 || it.url.indexOf(self.baseUrl) === 0 ? it.url : self.baseUrl + it.url) : '',
            value: it.reference || it.title || '',
            raw: it,
          };
        }).filter(function (it) { return it.label; });
      }

      function close() {
        open = false;
        dropdown.hidden = true;
        dropdown.innerHTML = '';
        items = [];
        active = -1;
        input.setAttribute('aria-expanded', 'false');
      }

      function setActive(i) {
        active = i;
        dropdown.querySelectorAll('.live-suggest-option').forEach(function (el, idx) {
          el.classList.toggle('active', idx === i);
        });
      }

      function pick(item) {
        if (!item) return;
        var mode = cfg.mode || 'fill';
        if (mode === 'goto' && item.url) {
          window.location.href = item.url;
          return;
        }
        input.value = item.label;
        close();
        if (mode === 'filter') {
          var form = input.closest('form');
          if (form) form.submit();
        }
      }

      function render(list) {
        items = normalize(list);
        if (!items.length) {
          dropdown.innerHTML = '<div class="product-picker-empty" role="status">No matches</div>';
          dropdown.hidden = false;
          open = true;
          return;
        }
        dropdown.innerHTML = items.map(function (it, i) {
          return '<button type="button" role="option" class="live-suggest-option lookup-picker-option product-picker-option' + (i === 0 ? ' active' : '') + '" data-idx="' + i + '">' +
            '<strong>' + PharmaUI.lookupPicker.esc(it.label) + '</strong>' +
            (it.sub ? '<span class="text-muted">' + PharmaUI.lookupPicker.esc(it.sub) + '</span>' : '') +
            '</button>';
        }).join('');
        dropdown.hidden = false;
        open = true;
        input.setAttribute('aria-expanded', 'true');
        setActive(0);
      }

      function search(q) {
        if (abortCtrl) abortCtrl.abort();
        if (!q || q.length < 1) { close(); return; }
        abortCtrl = new AbortController();
        fetch(suggestUrl(q), { signal: abortCtrl.signal, headers: { Accept: 'application/json' } })
          .then(function (r) { return r.ok ? r.json() : []; })
          .then(render)
          .catch(function (err) { if (err.name !== 'AbortError') close(); });
      }

      input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () { search(input.value.trim()); }, 160);
      });
      input.addEventListener('focus', function () {
        if (input.value.trim().length >= 1) search(input.value.trim());
      });
      input.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown' && items.length) { e.preventDefault(); setActive(Math.min(active + 1, items.length - 1)); }
        else if (e.key === 'ArrowUp' && items.length) { e.preventDefault(); setActive(Math.max(active - 1, 0)); }
        else if (e.key === 'Enter' && open && active >= 0 && items[active]) { e.preventDefault(); pick(items[active]); }
        else if (e.key === 'Escape') close();
      });
      dropdown.addEventListener('mousedown', function (e) {
        var btn = e.target.closest('.live-suggest-option');
        if (!btn) return;
        e.preventDefault();
        var idx = parseInt(btn.getAttribute('data-idx'), 10);
        if (!isNaN(idx) && items[idx]) pick(items[idx]);
      });
      document.addEventListener('click', function (e) {
        if (!wrap.contains(e.target) && e.target !== input) close();
      });
    },
  };

  /* ============================================================
     27f. Type-to-filter on long native <select> dropdowns
     Auto-enhances selects with many options (parties, products, etc.)
     ============================================================ */
  PharmaUI.searchableSelect = {
    MIN_OPTIONS: 10,

    init: function () {
      var self = this;
      document.querySelectorAll('select.form-select, select.form-control, select.filter-control').forEach(function (sel) {
        self.maybeEnhance(sel);
      });
      // Re-scan when line-item rows are added
      document.addEventListener('pharma:line-items-changed', function () {
        document.querySelectorAll('select.form-select, select.form-control').forEach(function (sel) {
          self.maybeEnhance(sel);
        });
      });
    },

    maybeEnhance: function (sel) {
      if (!sel || sel.dataset.searchableBound === '1') return;
      if (sel.multiple || sel.size > 1) return;
      if (sel.disabled || sel.getAttribute('data-no-search') === '1') return;
      if (sel.closest('[data-lookup-picker], .lookup-picker, .live-suggest-wrap')) return;
      if (sel.classList.contains('no-search') || sel.classList.contains('js-no-search')) return;
      var n = sel.options ? sel.options.length : 0;
      var force = sel.getAttribute('data-searchable') === '1';
      if (!force && n < this.MIN_OPTIONS) return;
      this.enhance(sel);
    },

    enhance: function (sel) {
      sel.dataset.searchableBound = '1';
      var self = this;
      var wrap = document.createElement('div');
      wrap.className = 'searchable-select position-relative';
      sel.parentNode.insertBefore(wrap, sel);
      wrap.appendChild(sel);
      sel.classList.add('searchable-select-native');
      sel.tabIndex = -1;
      sel.setAttribute('aria-hidden', 'true');
      // Keep select in form flow but visually replaced
      sel.style.position = 'absolute';
      sel.style.opacity = '0';
      sel.style.pointerEvents = 'none';
      sel.style.height = '0';
      sel.style.width = '0';
      sel.style.border = '0';

      var input = document.createElement('input');
      input.type = 'text';
      input.className = 'form-control searchable-select-input' + (sel.classList.contains('form-select-sm') || sel.classList.contains('filter-control') ? ' form-control-sm' : '');
      input.setAttribute('autocomplete', 'off');
      input.setAttribute('role', 'combobox');
      input.setAttribute('aria-autocomplete', 'list');
      input.placeholder = sel.getAttribute('data-search-placeholder') || 'Type to search…';
      if (sel.required) input.required = true;
      if (sel.classList.contains('is-invalid')) input.classList.add('is-invalid');
      wrap.insertBefore(input, sel);

      var dropdown = document.createElement('div');
      dropdown.className = 'searchable-select-dropdown product-picker-dropdown lookup-picker-dropdown';
      dropdown.setAttribute('role', 'listbox');
      dropdown.hidden = true;
      wrap.appendChild(dropdown);

      function selectedLabel() {
        var opt = sel.options[sel.selectedIndex];
        if (!opt || opt.value === '') return '';
        return (opt.textContent || '').trim();
      }
      input.value = selectedLabel();

      var items = [];
      var active = -1;
      var open = false;

      function optionList(q) {
        var qq = (q || '').toLowerCase().trim();
        var out = [];
        for (var i = 0; i < sel.options.length; i++) {
          var o = sel.options[i];
          var text = (o.textContent || '').trim();
          if (qq && text.toLowerCase().indexOf(qq) < 0 && String(o.value).toLowerCase().indexOf(qq) < 0) continue;
          out.push({ idx: i, value: o.value, label: text || '(blank)', disabled: o.disabled });
        }
        return out;
      }

      function close() {
        open = false;
        dropdown.hidden = true;
        dropdown.innerHTML = '';
        items = [];
        active = -1;
        input.setAttribute('aria-expanded', 'false');
        // Restore label for current selection if user typed without picking
        if (sel.value) input.value = selectedLabel();
      }

      function setActive(i) {
        active = i;
        dropdown.querySelectorAll('.searchable-select-option').forEach(function (el, idx) {
          el.classList.toggle('active', idx === i);
        });
      }

      function pick(item) {
        if (!item || item.disabled) return;
        sel.selectedIndex = item.idx;
        input.value = item.label === '(blank)' && item.value === '' ? '' : item.label;
        sel.dispatchEvent(new Event('change', { bubbles: true }));
        close();
      }

      function render(q) {
        items = optionList(q);
        if (!items.length) {
          dropdown.innerHTML = '<div class="product-picker-empty" role="status">No matches</div>';
          dropdown.hidden = false;
          open = true;
          return;
        }
        dropdown.innerHTML = items.slice(0, 40).map(function (it, i) {
          return '<button type="button" role="option" class="searchable-select-option lookup-picker-option product-picker-option' +
            (i === 0 ? ' active' : '') + (it.disabled ? ' disabled' : '') + '" data-idx="' + i + '"' + (it.disabled ? ' disabled' : '') + '>' +
            '<strong>' + PharmaUI.lookupPicker.esc(it.label) + '</strong></button>';
        }).join('');
        dropdown.hidden = false;
        open = true;
        input.setAttribute('aria-expanded', 'true');
        setActive(0);
      }

      input.addEventListener('focus', function () { render(input.value); });
      input.addEventListener('input', function () { render(input.value); });
      input.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown' && items.length) { e.preventDefault(); setActive(Math.min(active + 1, Math.min(items.length, 40) - 1)); }
        else if (e.key === 'ArrowUp' && items.length) { e.preventDefault(); setActive(Math.max(active - 1, 0)); }
        else if (e.key === 'Enter' && open && active >= 0 && items[active]) { e.preventDefault(); pick(items[active]); }
        else if (e.key === 'Escape') close();
      });
      dropdown.addEventListener('mousedown', function (e) {
        var btn = e.target.closest('.searchable-select-option');
        if (!btn || btn.disabled) return;
        e.preventDefault();
        var idx = parseInt(btn.getAttribute('data-idx'), 10);
        if (!isNaN(idx) && items[idx]) pick(items[idx]);
      });
      document.addEventListener('click', function (e) {
        if (!wrap.contains(e.target)) {
          if (open) close();
        }
      });
      sel.addEventListener('change', function () {
        input.value = selectedLabel();
      });
    },
  };

  PharmaUI.lineItems = {
    tables: [],

    init: function () {
      var self = this;
      self.baseUrl = (document.body.getAttribute('data-app-base') || '').replace(/\/$/, '');
      document.querySelectorAll('[data-pharma-line-items]').forEach(function (table) {
        self.initTable(table);
      });
    },

    initTable: function (table) {
      var mode = table.getAttribute('data-pharma-line-items') || 'buy';
      var tbody = table.querySelector('tbody')
        || table.querySelector('.trade-line-ui-body')
        || table.querySelector('#lineItemsBody');
      if (!tbody) return;

      var batchesJson = table.getAttribute('data-batches-json');
      var batchesByProduct = {};
      if (batchesJson) {
        try { batchesByProduct = JSON.parse(batchesJson) || {}; } catch (e) { batchesByProduct = {}; }
      } else if (window.__pharmaBatchesByProduct) {
        batchesByProduct = window.__pharmaBatchesByProduct;
      }

      var ctx = {
        table: table,
        mode: mode,
        tbody: tbody,
        tpl: document.getElementById('pharma-line-tpl-' + mode),
        addBtn: document.getElementById(table.getAttribute('data-add-btn') || 'addRowBtn'),
        batchesByProduct: batchesByProduct,
      };
      this.tables.push(ctx);

      var self = this;
      tbody.querySelectorAll('.line-item-row').forEach(function (row) {
        self.bindRow(ctx, row);
      });
      if (ctx.addBtn) {
        ctx.addBtn.addEventListener('click', function () {
          self.addRow(ctx);
        });
      }
      self.recalcAll(ctx);
    },

    addRow: function (ctx, focusFirst) {
      if (!ctx.tpl) return null;
      var clone = ctx.tpl.content.cloneNode(true);
      var row = clone.querySelector('.line-item-row');
      ctx.tbody.appendChild(clone);
      row = ctx.tbody.lastElementChild;
      if (ctx.mode === 'trade' && row) {
        var source = ctx.table.getAttribute('data-rate-source') || 'selling';
        var grid = row.querySelector('.trade-line-ui-grid');
        if (grid) {
          grid.classList.remove('trade-line-ui-grid--si', 'trade-line-ui-grid--ci');
          grid.classList.add(source === 'cost' ? 'trade-line-ui-grid--si' : 'trade-line-ui-grid--ci');
        }
        var rateLabel = row.querySelector('.trade-line-ui-field--rate .trade-line-ui-field-label');
        var totalLabel = row.querySelector('.trade-line-ui-field--total .trade-line-ui-field-label');
        var batchLabel = row.querySelector('.trade-line-ui-field--batch .trade-line-ui-field-label');
        if (rateLabel) rateLabel.textContent = source === 'cost' ? 'Purchase rate £' : 'Selling rate £';
        if (totalLabel) totalLabel.textContent = 'Total £';
        if (batchLabel) batchLabel.textContent = source === 'cost' ? 'Batch no.' : 'Batch';
      }
      this.bindRow(ctx, row);
      this.recalcAll(ctx);
      document.dispatchEvent(new CustomEvent('pharma:line-items-changed', { bubbles: true }));
      if (focusFirst !== false) {
        var first = row.querySelector('[data-line-focus]');
        if (first) first.focus();
      }
      return row;
    },

    bindRow: function (ctx, row) {
      var self = this;
      var rm = row.querySelector('.remove-row-btn');
      if (rm) {
        rm.addEventListener('click', function () {
          if (ctx.tbody.querySelectorAll('.line-item-row').length <= 1) {
            alert('At least one line is required.');
            return;
          }
          row.remove();
          self.recalcAll(ctx);
        });
      }

      row.querySelectorAll('.qty-ordered, .qty-input, .qty-received, .price-input, .rate-input, .discount-input, .rebate-input, .adjustment-input, .vat-input').forEach(function (el) {
        el.addEventListener('input', function () { self.recalcAll(ctx); });
        el.addEventListener('change', function () { self.recalcAll(ctx); });
      });

      self.bindProductPicker(ctx, row);
      self.bindEnterFlow(ctx, row);
      self.bindBatchMode(ctx, row);
      self.bindTradeLineUi(ctx, row);

      if (ctx.mode === 'receiving') {
        var qtyRec = row.querySelector('.qty-received');
        var qtyAcc = row.querySelector('.qty-accepted');
        if (qtyRec && qtyAcc) {
          qtyRec.addEventListener('input', function () {
            if (!row.dataset.acceptTouched) qtyAcc.value = qtyRec.value;
          });
          qtyAcc.addEventListener('input', function () { row.dataset.acceptTouched = '1'; });
        }
      }
    },

    composeProductDescription: function (product) {
      var parts = [product.name, product.strength, product.form]
        .map(function (part) { return part == null ? '' : String(part).trim(); })
        .filter(function (part) { return part !== ''; });
      var desc = parts.join(' ');
      var pack = product.pack_size == null ? '' : String(product.pack_size).trim();
      if (pack !== '') {
        desc += (desc !== '' ? ' ' : '') + '(' + pack + ')';
      }
      return desc || product.label || product.name || '';
    },

    setTradeLineSelection: function (row, product, selected) {
      var search = row.querySelector('.trade-line-ui-search');
      var selectedEl = row.querySelector('.trade-line-ui-selected');
      var nameEl = row.querySelector('.trade-line-ui-name');
      var skuText = row.querySelector('.trade-line-ui-sku-text');
      if (!search || !selectedEl) return;
      if (selected) {
        row.setAttribute('data-has-product', '1');
        search.hidden = true;
        selectedEl.hidden = false;
        if (nameEl) nameEl.textContent = this.composeProductDescription(product || {});
        if (skuText) {
          skuText.textContent = product && product.sku ? ('SKU: ' + product.sku) : '';
        }
      } else {
        row.setAttribute('data-has-product', '0');
        search.hidden = false;
        selectedEl.hidden = true;
        if (nameEl) nameEl.textContent = '';
        if (skuText) skuText.textContent = '';
      }
    },

    bindTradeLineUi: function (ctx, row) {
      if (!row.classList.contains('trade-line-ui-line') || row.dataset.tradeUiBound === '1') return;
      row.dataset.tradeUiBound = '1';
      var self = this;
      var moreBtn = row.querySelector('.trade-line-ui-more-btn');
      var morePanel = row.querySelector('.trade-line-ui-more');
      if (moreBtn && morePanel) {
        morePanel.hidden = true;
        moreBtn.setAttribute('aria-expanded', 'false');
        moreBtn.addEventListener('click', function () {
          var open = morePanel.hidden;
          morePanel.hidden = !open;
          moreBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
      }
      var changeBtn = row.querySelector('.trade-line-ui-change-product');
      if (changeBtn) {
        changeBtn.addEventListener('click', function () {
          var hiddenId = row.querySelector('.product-id-input');
          var hiddenName = row.querySelector('.product-name-hidden');
          var input = row.querySelector('.product-picker-input');
          if (hiddenId) hiddenId.value = '';
          if (hiddenName) hiddenName.value = '';
          if (input) {
            delete input.dataset.selectedLabel;
            input.focus();
            if (input.select) input.select();
          }
          self.setTradeLineSelection(row, null, false);
        });
      }
      var batchSel = row.querySelector('.batch-select');
      if (batchSel) {
        var syncBatchMeta = function () {
          var opt = batchSel.options[batchSel.selectedIndex];
          var expiry = row.querySelector('.trade-line-ui-expiry-display');
          var avail = row.querySelector('.trade-line-ui-available-display');
          if (expiry) expiry.value = opt && opt.value ? (opt.dataset.expiry || '') : '';
          if (avail) avail.value = opt && opt.value ? (opt.dataset.avail || '') : '';
        };
        batchSel.addEventListener('change', syncBatchMeta);
        syncBatchMeta();
      }
    },

    bindEnterFlow: function (ctx, row) {
      var self = this;
      row.querySelectorAll('[data-line-focus]').forEach(function (field) {
        if (field.dataset.enterBound === '1') return;
        field.dataset.enterBound = '1';
        field.addEventListener('keydown', function (e) {
          if (e.key !== 'Enter' || e.isComposing || field.classList.contains('product-picker-input')) return;
          e.preventDefault();
          var fields = self.focusableFields(row);
          var idx = fields.indexOf(field);
          if (idx < fields.length - 1) {
            fields[idx + 1].focus();
            if (fields[idx + 1].select) fields[idx + 1].select();
            return;
          }
          var nextRow = row.nextElementSibling;
          if (nextRow && nextRow.classList.contains('line-item-row')) {
            var nextFields = self.focusableFields(nextRow);
            if (nextFields[0]) nextFields[0].focus();
          } else {
            self.addRow(ctx, true);
          }
        });
      });
    },

    focusableFields: function (row) {
      return Array.prototype.slice.call(row.querySelectorAll('[data-line-focus]')).filter(function (el) {
        return !el.hidden && !el.disabled && !el.readOnly && el.offsetParent !== null;
      });
    },

    focusNext: function (row, current) {
      var fields = this.focusableFields(row);
      var idx = fields.indexOf(current);
      var next = idx >= 0 ? fields[idx + 1] : fields[0];
      if (next) {
        next.focus();
        if (next.select) next.select();
      }
    },

    bindBatchMode: function (ctx, row) {
      if (ctx.mode !== 'trade') return;
      var self = this;
      var mode = row.querySelector('.batch-mode-select');
      var stock = row.querySelector('.stock-batch-select');
      var manual = row.querySelector('.manual-batch-input');
      var expiry = row.querySelector('.expiry-input');
      if (!mode || !stock || !manual || !expiry) return;

      function applyMode() {
        var value = mode.value;
        stock.hidden = value !== 'stock';
        manual.hidden = value !== 'manual';
        expiry.disabled = false;
        expiry.readOnly = value !== 'manual';
        expiry.tabIndex = value !== 'manual' ? -1 : 0;
        expiry.classList.toggle('field-locked', value !== 'manual');
        if (value === 'pending') {
          stock.value = '';
          manual.value = '';
          expiry.value = '';
        } else if (value === 'stock') {
          manual.value = '';
        } else {
          stock.value = '';
        }
      }
      mode.addEventListener('change', function () {
        applyMode();
        var target = mode.value === 'stock' ? stock : (mode.value === 'manual' ? manual : row.querySelector('.rate-input'));
        if (target) target.focus();
      });
      function syncStockBatch() {
        var opt = stock.options[stock.selectedIndex];
        manual.value = opt ? (opt.dataset.batch || '') : '';
        expiry.value = opt ? (opt.dataset.expiry || '') : '';
      }
      stock.addEventListener('change', syncStockBatch);
      applyMode();
      if (mode.value === 'stock') syncStockBatch();
    },

    bindProductPicker: function (ctx, row) {
      var self = this;
      var input = row.querySelector('.product-picker-input');
      var dropdown = row.querySelector('.product-picker-dropdown');
      var hiddenId = row.querySelector('.product-id-input');
      if (!input || !dropdown || !hiddenId || input.dataset.pickerBound === '1') return;
      input.dataset.pickerBound = '1';

      var timer = null;
      var abortCtrl = null;
      var requestSeq = 0;
      var items = [];
      var active = -1;
      var open = false;
      var loading = false;
      var selectOnLoad = false;

      function setActive(idx) {
        active = idx;
        dropdown.querySelectorAll('.product-picker-option').forEach(function (el, i) {
          el.classList.toggle('active', i === active);
          el.setAttribute('aria-selected', i === active ? 'true' : 'false');
          el.tabIndex = -1;
        });
      }

      function close() {
        dropdown.setAttribute('hidden', '');
        dropdown.innerHTML = '';
        items = [];
        active = -1;
        open = false;
        loading = false;
        selectOnLoad = false;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
      }

      function pick(product) {
        if (!product) return;
        hiddenId.value = product.id;
        // Keep stored product name (not composed description) in the POST/name field.
        if (input.name === 'product_name[]') {
          input.value = product.name || '';
        } else {
          input.value = product.label || product.name;
        }
        input.dataset.selectedLabel = product.label || product.name;
        self.applyProduct(ctx, row, product);
        self.setTradeLineSelection(row, product, true);
        close();
        self.focusNext(row, input);
      }

      function render(list, seq) {
        if (seq !== requestSeq) return;
        loading = false;
        items = Array.isArray(list) ? list : [];
        active = items.length ? 0 : -1;
        if (!items.length) {
          dropdown.innerHTML = '<div class="product-picker-empty" role="status">No products match</div>';
          dropdown.removeAttribute('hidden');
          open = true;
          input.setAttribute('aria-expanded', 'true');
          selectOnLoad = false;
          return;
        }
        var listId = 'product-picker-list-' + (row.dataset.lineKey || Math.random().toString(36).slice(2, 8));
        dropdown.id = listId;
        input.setAttribute('aria-controls', listId);
        dropdown.innerHTML = items.map(function (p, i) {
          var optId = listId + '-opt-' + i;
          return '<button type="button" role="option" id="' + optId + '" class="product-picker-option" data-idx="' + i + '" tabindex="-1" aria-selected="' + (i === 0 ? 'true' : 'false') + '">' +
            '<strong>' + self.esc(p.label || p.name) + '</strong>' +
            '<span class="text-muted">Available: ' + (p.available_qty != null ? p.available_qty : p.current_stock) + ' · Cost £' + Number(p.cost_price).toFixed(2) + ' · Sell £' + Number(p.selling_price).toFixed(2) + '</span></button>';
        }).join('');
        dropdown.removeAttribute('hidden');
        open = true;
        input.setAttribute('aria-expanded', 'true');
        setActive(0);
        if (selectOnLoad) {
          selectOnLoad = false;
          pick(items[0]);
        }
      }

      function search(q, fromEnter) {
        if (abortCtrl) abortCtrl.abort();
        if (q.length < 1) { close(); return; }
        loading = true;
        selectOnLoad = !!fromEnter;
        abortCtrl = new AbortController();
        var seq = ++requestSeq;
        fetch(self.baseUrl + '/product/suggest?q=' + encodeURIComponent(q), {
          signal: abortCtrl.signal,
          headers: { 'Accept': 'application/json' },
        }).then(function (r) { return r.ok ? r.json() : []; })
          .then(function (list) { render(list, seq); })
          .catch(function (err) {
            if (err.name !== 'AbortError') {
              loading = false;
              selectOnLoad = false;
              close();
            }
          });
      }

      input.setAttribute('role', 'combobox');
      input.setAttribute('aria-autocomplete', 'list');
      input.setAttribute('aria-expanded', 'false');
      dropdown.setAttribute('role', 'listbox');

      input.addEventListener('input', function () {
        hiddenId.value = '';
        delete input.dataset.selectedLabel;
        items = [];
        active = -1;
        selectOnLoad = false;
        clearTimeout(timer);
        timer = setTimeout(function () { search(input.value.trim(), false); }, 160);
      });

      input.addEventListener('focus', function () {
        if (!hiddenId.value && input.value.trim().length >= 1) search(input.value.trim(), false);
      });

      input.addEventListener('keydown', function (e) {
        if (e.isComposing) return;
        if (e.key === 'ArrowDown' && items.length) {
          e.preventDefault();
          setActive(Math.min(active + 1, items.length - 1));
          var opt = dropdown.querySelector('.product-picker-option.active');
          if (opt) input.setAttribute('aria-activedescendant', opt.id);
        } else if (e.key === 'ArrowUp' && items.length) {
          e.preventDefault();
          setActive(Math.max(active - 1, 0));
          var optUp = dropdown.querySelector('.product-picker-option.active');
          if (optUp) input.setAttribute('aria-activedescendant', optUp.id);
        } else if (e.key === 'Enter') {
          e.preventDefault();
          if (open && active >= 0 && items[active]) {
            pick(items[active]);
          } else if (open && items.length === 1) {
            pick(items[0]);
          } else if (!open && hiddenId.value) {
            self.focusNext(row, input);
          } else if (loading || (input.value.trim() && !items.length)) {
            search(input.value.trim(), true);
          }
        } else if (e.key === 'Escape') {
          close();
        }
      });

      dropdown.addEventListener('mousedown', function (e) {
        var btn = e.target.closest('.product-picker-option');
        if (!btn || !dropdown.contains(btn)) return;
        e.preventDefault();
        pick(items[parseInt(btn.getAttribute('data-idx'), 10)]);
      });

      if (!ctx._pickerOutsideBound) {
        ctx._pickerOutsideBound = true;
        document.addEventListener('click', function (e) {
          ctx.tbody.querySelectorAll('.line-item-row').forEach(function (r) {
            if (!r.contains(e.target)) {
              var dd = r.querySelector('.product-picker-dropdown');
              if (dd && !dd.hasAttribute('hidden')) {
                dd.setAttribute('hidden', '');
                dd.innerHTML = '';
              }
            }
          });
        });
      }
    },

    applyProduct: function (ctx, row, product) {
      var nameInput = row.querySelector('.product-name-input');
      var hiddenName = row.querySelector('.product-name-hidden');
      if (nameInput) {
        nameInput.value = product.name;
        if (!nameInput.classList.contains('field-locked')) {
          // invoice mode: allow edit until product picked then optional lock
        }
      }
      if (hiddenName) hiddenName.value = product.name;

      var list = row.querySelector('.list-price-input');
      var price = row.querySelector('.price-input');
      var costBasis = row.querySelector('.cost-basis-input');
      var vat = row.querySelector('.vat-input');

      if (ctx.mode === 'sell') {
        if (list) list.value = Number(product.selling_price || 0).toFixed(2);
        if (price) price.value = Number(product.selling_price || 0).toFixed(2);
        if (costBasis) costBasis.value = Number(product.cost_price || 0).toFixed(4);
        this.populateBatches(ctx, row, product.id);
      } else if (ctx.mode === 'trade') {
        var rate = row.querySelector('.rate-input');
        var source = ctx.table.getAttribute('data-rate-source') || 'selling';
        if (rate) rate.value = Number(source === 'cost' ? product.cost_price : product.selling_price || 0).toFixed(4);
        this.populateBatches(ctx, row, product.id);
      } else if (ctx.mode === 'invoice') {
        if (list) list.value = Number(product.selling_price || product.cost_price || 0).toFixed(2);
        if (price) price.value = Number(product.selling_price || product.cost_price || 0).toFixed(2);
        if (nameInput && !nameInput.classList.contains('field-locked')) nameInput.value = product.name;
      } else {
        if (list) list.value = Number(product.cost_price || 0).toFixed(2);
        if (price) price.value = Number(product.cost_price || 0).toFixed(2);
      }

      if (vat) {
        var vr = parseFloat(product.vat_rate) || 20;
        vat.value = vr > 10 ? '20' : (vr > 0 ? '5' : '0');
      }
      this.calcRow(ctx, row);
    },

    populateBatches: function (ctx, row, productId) {
      var sel = row.querySelector('.batch-select, .stock-batch-select');
      var info = row.querySelector('.batch-info');
      if (!sel) return;
      var batches = ctx.batchesByProduct[String(productId)] || ctx.batchesByProduct[productId] || [];
      var emptyLabel = sel.classList.contains('stock-batch-select') ? '— Select batch —' : '— No batch —';
      sel.innerHTML = '<option value="">' + emptyLabel + '</option>';
      batches.forEach(function (b) {
        var opt = document.createElement('option');
        opt.value = b.id;
        opt.textContent = (b.batch_number || '') + ' | Exp:' + (b.expiry_date || '') + ' | Avail:' + b.quantity_available;
        opt.dataset.batch = b.batch_number || '';
        opt.dataset.expiry = b.expiry_date || '';
        opt.dataset.avail = b.quantity_available != null ? String(b.quantity_available) : '';
        sel.appendChild(opt);
      });
      if (info) info.textContent = batches.length ? batches.length + ' batch(es) available (FEFO)' : 'No available batch';
      var expiry = row.querySelector('.trade-line-ui-expiry-display');
      var avail = row.querySelector('.trade-line-ui-available-display');
      if (expiry) expiry.value = '';
      if (avail) avail.value = '';
    },

    calcRow: function (ctx, row) {
      var mode = ctx.mode;
      var qty = parseFloat((row.querySelector('.qty-ordered, .qty-input') || {}).value) || 0;
      var price = parseFloat((row.querySelector('.price-input, .rate-input') || {}).value) || 0;
      var disc = parseFloat((row.querySelector('.discount-input') || {}).value) || 0;
      var rebate = parseFloat((row.querySelector('.rebate-input, .adjustment-input') || {}).value) || 0;
      var afterDisc = price * (1 - Math.min(100, Math.max(0, disc)) / 100);
      if (mode === 'trade') afterDisc = Math.max(0, afterDisc - rebate);

      if (mode === 'sell') {
        var cost = parseFloat((row.querySelector('.cost-basis-input') || {}).value) || 0;
        var netCost = Math.max(0, cost - rebate);
        var netMargin = afterDisc - netCost;
        var nm = row.querySelector('.net-margin-input');
        if (nm) nm.value = netMargin.toFixed(4);
        var badge = row.querySelector('[data-margin-badge]');
        if (badge) badge.textContent = 'Margin £' + netMargin.toFixed(2) + '/unit';
      } else {
        var net = Math.max(0, afterDisc - rebate);
        var nc = row.querySelector('.net-cost-input, .net-margin-input');
        if (nc) nc.value = net.toFixed(4);
      }

      var lt = row.querySelector('.line-total');
      if (lt) lt.value = (Math.round(qty * afterDisc * 100) / 100).toFixed(2);
      var vatAmount = row.querySelector('.vat-amount');
      var vatRate = parseFloat((row.querySelector('.vat-input') || {}).value) || 0;
      if (vatAmount) vatAmount.value = (Math.round(qty * afterDisc * vatRate) / 100).toFixed(2);
    },

    recalcAll: function (ctx) {
      var self = this;
      var subtotal = 0;
      var vatTotal = 0;
      var netCostTotal = 0;
      var vatBreakdown = {0: 0, 5: 0, 20: 0};
      ctx.tbody.querySelectorAll('.line-item-row').forEach(function (row) {
        self.calcRow(ctx, row);
        var lt = parseFloat((row.querySelector('.line-total') || {}).value) || 0;
        var vr = parseFloat((row.querySelector('.vat-input') || {}).value) || 0;
        var qty = parseFloat((row.querySelector('.qty-ordered, .qty-input') || {}).value) || 0;
        var netUnit = parseFloat((row.querySelector('.net-cost-input, .net-margin-input') || {}).value) || 0;
        subtotal += lt;
        vatTotal += Math.round(lt * (vr / 100) * 100) / 100;
        vatBreakdown[vr] = (vatBreakdown[vr] || 0) + Math.round(lt * (vr / 100) * 100) / 100;
        netCostTotal += Math.round(qty * netUnit * 100) / 100;
      });
      var grand = Math.round((subtotal + vatTotal) * 100) / 100;
      var subEl = document.getElementById('subtotalDisplay');
      var vatEl = document.getElementById('vatTotalDisplay');
      var grandEl = document.getElementById('grandTotalDisplay');
      var netEl = document.getElementById('netCostTotalDisplay');
      if (subEl) subEl.value = subtotal.toFixed(2);
      if (vatEl) vatEl.value = vatTotal.toFixed(2);
      if (grandEl) grandEl.value = grand.toFixed(2);
      if (netEl) netEl.value = netCostTotal.toFixed(2);
      var netAmount = document.querySelector('input[name="net_amount"]');
      var vatAmount = document.querySelector('input[name="vat_amount"]');
      var grossAmount = document.querySelector('input[name="gross_amount"]');
      if (netAmount) netAmount.value = subtotal.toFixed(2);
      if (vatAmount) vatAmount.value = vatTotal.toFixed(2);
      if (grossAmount) grossAmount.value = grand.toFixed(2);
      [0, 5, 20].forEach(function (rate) {
        var el = document.getElementById('vatBreakdown' + rate);
        if (el) el.textContent = '£' + (vatBreakdown[rate] || 0).toFixed(2);
      });
    },

    esc: function (s) {
      return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    },
  };

  /* ============================================================
     28. Sidebar Group Data-attribute Toggle
     (Removed — handled in section 4 sidebar.init to avoid double-toggle)
     ============================================================ */

  /* ============================================================
     29. Confirm Data Attribute (general, non-delete)
     ============================================================ */
  document.addEventListener('submit', function (e) {
    const form = e.target;
    const confirmMsg = form.getAttribute('data-confirm');
    if (confirmMsg && !form._confirmed) {
      e.preventDefault();
      PharmaUI.confirmDelete.show(confirmMsg, function () {
        form._confirmed = true;
        form.submit();
      });
    }
  });

  /* ============================================================
     30. Licence progress bar animation on page load
     ============================================================ */
  document.addEventListener('DOMContentLoaded', function () {
    setTimeout(function () {
      document.querySelectorAll('.licence-progress-fill[data-width]').forEach(function (bar) {
        bar.style.transition = 'width 0.9s cubic-bezier(0.4, 0, 0.2, 1)';
        bar.style.width = bar.getAttribute('data-width') + '%';
      });
    }, 300);
  });

  /* ============================================================
     31. Tooltips init (Bootstrap)
     ============================================================ */
  document.addEventListener('DOMContentLoaded', function () {
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
      document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        bootstrap.Tooltip.getOrCreateInstance(el);
      });
    }
  });

  /* ============================================================
     32. Smart attachments — Take photo / Upload PDF
     ============================================================ */
  PharmaUI.smartAttachment = {
    isMobileLike: function () {
      try {
        if (window.matchMedia('(pointer: coarse)').matches) return true;
        if (window.matchMedia('(max-width: 768px)').matches) return true;
      } catch (e) {}
      return false;
    },

    imageAccept: function (fallback) {
      var base = 'image/*,.jpg,.jpeg,.png,.gif,.webp';
      return fallback && String(fallback).indexOf('image') === -1
        ? base + ',' + fallback
        : (fallback || base);
    },

    bind: function (root) {
      if (!root || root.getAttribute('data-sa-bound') === '1') return;
      root.setAttribute('data-sa-bound', '1');
      var input = root.querySelector('input[type="file"]');
      if (!input) return;
      var hint = root.querySelector('[data-sa-hint]');
      var chosen = root.querySelector('[data-sa-chosen]');
      var uploadLabel = root.querySelector('.smart-attachment__upload-label');
      var mobile = PharmaUI.smartAttachment.isMobileLike();
      var defaultAccept = input.getAttribute('data-sa-accept') || input.getAttribute('accept') || '';

      if (uploadLabel) {
        uploadLabel.textContent = mobile ? 'Upload photo / PDF / other' : 'Upload PDF / file';
      }
      if (hint) {
        hint.textContent = mobile
          ? 'On this device, Take photo is recommended. You can also upload a photo, PDF or other allowed file.'
          : 'On desktop, Upload PDF is recommended. Take photo is available when the device has a camera.';
      }

      root.querySelectorAll('[data-sa-action]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var action = btn.getAttribute('data-sa-action');
          if (action === 'photo') {
            input.setAttribute('accept', PharmaUI.smartAttachment.imageAccept(defaultAccept));
            input.setAttribute('capture', 'environment');
          } else {
            if (defaultAccept) input.setAttribute('accept', defaultAccept);
            else input.removeAttribute('accept');
            input.removeAttribute('capture');
          }
          input.click();
        });
      });

      input.addEventListener('change', function () {
        if (!chosen) return;
        if (input.files && input.files.length) {
          var names = [];
          for (var i = 0; i < input.files.length; i++) names.push(input.files[i].name);
          chosen.textContent = 'Selected: ' + names.join(', ');
        } else {
          chosen.textContent = '';
        }
      });
    },

    init: function () {
      document.querySelectorAll('[data-smart-attachment]').forEach(function (el) {
        PharmaUI.smartAttachment.bind(el);
      });
    }
  };

  /* ============================================================
     33. Mobile table scroll hint
     Shows a subtle "scroll for more" affordance above any
     .table-responsive / .portal-ui-table-wrap container whose
     content actually overflows horizontally. Only rendered when
     there is overflow, and only once per container.
     ============================================================ */
  document.addEventListener('DOMContentLoaded', function () {
    function addHint(wrap) {
      if (wrap.getAttribute('data-scroll-hint') === '1') return;
      wrap.setAttribute('data-scroll-hint', '1');
      var hint = document.createElement('div');
      hint.className = 'table-scroll-hint';
      hint.setAttribute('aria-hidden', 'true');
      hint.innerHTML = '<i class="bi bi-arrow-bar-right"></i> Scroll for more columns';
      wrap.parentNode.insertBefore(hint, wrap);
      wrap.addEventListener('scroll', function () {
        var max = wrap.scrollWidth - wrap.clientWidth;
        if (max <= 0) { hint.style.display = 'none'; return; }
        hint.style.opacity = (wrap.scrollLeft >= max - 2) ? '0' : '1';
      });
    }
    function check() {
      document.querySelectorAll('.table-responsive, .portal-ui-table-wrap').forEach(function (wrap) {
        if (wrap.scrollWidth > wrap.clientWidth + 2) addHint(wrap);
      });
    }
    // run after render + after any late table population
    setTimeout(check, 250);
    if (typeof MutationObserver !== 'undefined') {
      new MutationObserver(function () { check(); })
        .observe(document.body, { childList: true, subtree: true });
    }
  });

})(window, document);
