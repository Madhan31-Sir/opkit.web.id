/* Operator Kit (opkit.web.id) — Interactivity */
(function () {
    'use strict';

    function formatRupiah(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    }

    function buildWaUrl(message) {
        var phone = (document.body.getAttribute('data-wa-phone') || '6281234567890').replace(/[^0-9]/g, '');
        if (phone.indexOf('0') === 0) phone = '62' + phone.slice(1);
        return 'https://wa.me/' + phone + '?text=' + encodeURIComponent(message);
    }

    // 1. Mobile Navigation Toggle
    var navToggle = document.querySelector('[data-nav-toggle]');
    var navMenu = document.querySelector('[data-nav-menu]');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function () {
            navMenu.classList.toggle('open');
        });
        navMenu.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                navMenu.classList.remove('open');
            });
        });
    }

    // 2. Hero App Preview Tabs
    var tabButtons = document.querySelectorAll('[data-preview-tab]');
    var tabPanes = document.querySelectorAll('[data-preview-pane]');
    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = btn.getAttribute('data-preview-tab');
            tabButtons.forEach(function (b) { b.classList.toggle('active', b === btn); });
            tabPanes.forEach(function (p) {
                p.classList.toggle('active', p.getAttribute('data-preview-pane') === target);
            });
        });
    });

    // 3. Floating WhatsApp Popup Widget
    var waWidget = document.querySelector('[data-wa-widget]');
    if (waWidget) {
        var waPopup = waWidget.querySelector('[data-wa-popup]');
        waWidget.querySelectorAll('[data-wa-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!waPopup) return;
                waPopup.hidden = !waPopup.hidden;
            });
        });
    }

    // 4. Home Interactive Package & Add-on Configurator
    var configurator = document.querySelector('[data-configurator]');
    if (configurator) {
        var checks = Array.prototype.slice.call(configurator.querySelectorAll('.config-check'));
        var itemsBox = configurator.querySelector('[data-summary-items]');
        var totalEl = configurator.querySelector('[data-summary-total]');
        var checkoutBtn = configurator.querySelector('[data-checkout-btn]');
        var waOrderBtn = configurator.querySelector('[data-wa-order-btn]');
        var selectAllBtn = configurator.querySelector('[data-select-all-addons]');

        function syncConfigurator() {
            var selected = [];
            var total = 0;

            checks.forEach(function (cb) {
                var card = cb.closest('.config-item');
                if (card) card.classList.toggle('is-checked', cb.checked);
                if (cb.checked) {
                    var price = parseInt(cb.getAttribute('data-price') || '0', 10);
                    selected.push({
                        id: cb.value,
                        name: cb.getAttribute('data-name') || 'Modul',
                        price: price
                    });
                    total += price;
                }
            });

            if (itemsBox) {
                if (selected.length === 0) {
                    itemsBox.innerHTML = '<div style="font-size:0.86rem;color:#64748b;">Belum ada paket/modul yang dicentang.</div>';
                } else {
                    itemsBox.innerHTML = selected.map(function (item) {
                        return '<div class="summary-item-row"><span>' + escapeHtml(item.name) + '</span><strong>' + formatRupiah(item.price) + '</strong></div>';
                    }).join('');
                }
            }

            if (totalEl) totalEl.textContent = formatRupiah(total);

            var ids = selected.map(function (s) { return s.id; }).join(',');
            if (checkoutBtn) {
                checkoutBtn.setAttribute('href', ids ? '/checkout?modules=' + encodeURIComponent(ids) : '/checkout');
            }

            if (waOrderBtn) {
                var listText = selected.length > 0
                    ? selected.map(function (s, idx) { return (idx + 1) + '. ' + s.name + ' (' + formatRupiah(s.price) + ')'; }).join('\n')
                    : '- Belum memilih modul spesifik';
                var msg = 'Halo Admin Operator Kit (opkit.web.id),\nSaya tertarik memesan paket berikut:\n' + listText + '\nEstimasi Total: ' + formatRupiah(total) + '\n\nMohon info demo & panduan instalasinya.';
                waOrderBtn.setAttribute('href', buildWaUrl(msg));
            }
        }

        checks.forEach(function (cb) {
            cb.addEventListener('change', syncConfigurator);
        });

        if (selectAllBtn) {
            selectAllBtn.addEventListener('click', function () {
                var addons = checks.filter(function (c) { return c.getAttribute('data-category') === 'addon'; });
                var allChecked = addons.every(function (c) { return c.checked; });
                addons.forEach(function (c) { c.checked = !allChecked; });
                syncConfigurator();
            });
        }

        // "+ Kalkulator" buttons on addon cards
        document.querySelectorAll('[data-select-module]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = btn.getAttribute('data-select-module');
                var match = checks.find(function (c) { return c.value === id; });
                if (match) {
                    match.checked = true;
                    syncConfigurator();
                    var hargaSec = document.getElementById('harga');
                    if (hargaSec) hargaSec.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });

        syncConfigurator();
    }

    // 5. Checkout Page Live Calculator & Payment Method Radio Highlight
    var checkoutForm = document.querySelector('[data-checkout-form]');
    if (checkoutForm) {
        var modChecks = Array.prototype.slice.call(checkoutForm.querySelectorAll('input[name="module_ids[]"]'));
        var summaryItemsEl = checkoutForm.querySelector('[data-checkout-summary-items]');
        var totalEl2 = checkoutForm.querySelector('[data-checkout-total]');
        var waCheckoutBtn = checkoutForm.querySelector('[data-checkout-wa-btn]');

        function syncCheckout() {
            var selected = [];
            var total = 0;
            modChecks.forEach(function (cb) {
                var wrap = cb.closest('.checkout-mod-item');
                if (wrap) wrap.classList.toggle('selected', cb.checked);
                if (cb.checked) {
                    var price = parseInt(cb.getAttribute('data-price') || '0', 10);
                    selected.push({ name: cb.getAttribute('data-name') || 'Modul', price: price });
                    total += price;
                }
            });

            if (summaryItemsEl) {
                if (selected.length === 0) {
                    summaryItemsEl.innerHTML = '<div style="font-size:0.86rem;color:#dc2626;">Pilih minimal 1 paket atau modul.</div>';
                } else {
                    summaryItemsEl.innerHTML = selected.map(function (s) {
                        return '<div class="summary-item-row"><span>' + escapeHtml(s.name) + '</span><strong>' + formatRupiah(s.price) + '</strong></div>';
                    }).join('');
                }
            }
            if (totalEl2) totalEl2.textContent = formatRupiah(total);

            if (waCheckoutBtn && selected.length > 0) {
                var lines = selected.map(function (s) { return '- ' + s.name + ' (' + formatRupiah(s.price) + ')'; }).join('\n');
                waCheckoutBtn.setAttribute('href', buildWaUrl('Halo Admin OpKit (opkit.web.id), saya sedang di halaman checkout untuk:\n' + lines + '\nTotal: ' + formatRupiah(total) + '\nMohon bantuannya.'));
            }
        }

        modChecks.forEach(function (cb) { cb.addEventListener('change', syncCheckout); });
        syncCheckout();

        var payRadios = checkoutForm.querySelectorAll('input[name="payment_method"]');
        payRadios.forEach(function (r) {
            r.addEventListener('change', function () {
                payRadios.forEach(function (x) {
                    var lbl = x.closest('.payment-option');
                    if (lbl) lbl.classList.toggle('active', x.checked);
                });
            });
        });
    }

    // 6. Order Page: Copy License Key & Auto-Polling Payment Status
    document.querySelectorAll('[data-copy-target]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var sel = btn.getAttribute('data-copy-target');
            var el = sel ? document.querySelector(sel) : null;
            if (!el) return;
            var text = el.textContent.trim();
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    var old = btn.textContent;
                    btn.textContent = 'Tersalin!';
                    setTimeout(function () { btn.textContent = old; }, 1800);
                });
            }
        });
    });

    var orderPage = document.querySelector('[data-order-page]');
    if (orderPage && orderPage.getAttribute('data-order-status') === 'PENDING') {
        var code = orderPage.getAttribute('data-order-code');
        var pollTimer = setInterval(function () {
            fetch('/order/' + encodeURIComponent(code) + '/status', { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data && data.status && data.status !== 'PENDING') {
                        clearInterval(pollTimer);
                        window.location.reload();
                    }
                })
                .catch(function () {});
        }, 5000);
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }
})();
