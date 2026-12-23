/* Success Stationary — client-side helpers */
(function () {
    'use strict';

    // Mobile navigation toggle
    var toggle = document.getElementById('navToggle');
    var nav = document.getElementById('mainNav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            nav.classList.toggle('open');
        });
    }

    // Auto-submit products filters on change (progressive enhancement)
    var filterForm = document.getElementById('filterForm');
    if (filterForm) {
        filterForm.querySelectorAll('select').forEach(function (sel) {
            sel.addEventListener('change', function () { filterForm.submit(); });
        });
    }

    // Confirm before destructive admin actions
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!window.confirm(el.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    // Live points-redemption preview on the checkout page
    var pointsInput = document.getElementById('points_to_use');
    if (pointsInput) {
        var pointValue = parseFloat(pointsInput.dataset.value || '0.10');
        var subtotal = parseFloat(pointsInput.dataset.subtotal || '0');
        var maxPoints = parseInt(pointsInput.dataset.max || '0', 10);
        var discountEl = document.getElementById('previewDiscount');
        var totalEl = document.getElementById('previewTotal');

        function recalc() {
            var pts = parseInt(pointsInput.value || '0', 10);
            if (isNaN(pts) || pts < 0) pts = 0;
            if (pts > maxPoints) { pts = maxPoints; pointsInput.value = maxPoints; }
            var discount = Math.min(pts * pointValue, subtotal);
            if (discountEl) discountEl.textContent = '- RM ' + discount.toFixed(2);
            if (totalEl) totalEl.textContent = 'RM ' + (subtotal - discount).toFixed(2);
        }
        pointsInput.addEventListener('input', recalc);
        recalc();
    }
})();
