/* Cinema Ticket Booking System - small progressive-enhancement helpers */
(function () {
    'use strict';

    // ---- Seat selection -------------------------------------------------
    var seatMap = document.querySelector('[data-seat-map]');
    if (seatMap) {
        var maxSeats = parseInt(seatMap.getAttribute('data-max') || '10', 10);
        var selected = new Set();
        var counter = document.getElementById('selected-count');
        var totalOut = document.getElementById('selected-total');
        var form = document.getElementById('hold-form');
        var hidden = document.getElementById('seat-inputs');
        var submit = document.getElementById('hold-submit');

        function refresh() {
            if (counter) { counter.textContent = String(selected.size); }
            var total = 0;
            selected.forEach(function (id) {
                var el = document.querySelector('.seat[data-seat-id="' + id + '"]');
                if (el) { total += parseFloat(el.getAttribute('data-price') || '0'); }
            });
            if (totalOut) { totalOut.textContent = total.toFixed(2) + ' EGP'; }
            if (submit) {
                submit.disabled = selected.size === 0 || selected.size > maxSeats;
                submit.textContent = selected.size === 0 ? 'Select seats to continue' : 'Hold ' + selected.size + ' seat(s) and continue';
            }
            if (hidden) {
                hidden.innerHTML = '';
                selected.forEach(function (id) {
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'seats[]';
                    input.value = id;
                    hidden.appendChild(input);
                });
            }
        }

        seatMap.addEventListener('click', function (event) {
            var seat = event.target.closest('.seat');
            if (!seat) { return; }
            if (seat.classList.contains('is-sold') || seat.classList.contains('is-held') || seat.classList.contains('is-blocked')) {
                return;
            }
            var id = seat.getAttribute('data-seat-id');
            if (selected.has(id)) {
                selected.delete(id);
                seat.classList.remove('is-selected');
            } else {
                if (selected.size >= maxSeats) {
                    var warn = document.getElementById('seat-warning');
                    if (warn) { warn.textContent = 'A booking can contain at most ' + maxSeats + ' seats.'; }
                    return;
                }
                selected.add(id);
                seat.classList.add('is-selected');
            }
            refresh();
        });

        // seats pre-selected by the server (adjacent-seat suggestion)
        seatMap.querySelectorAll('.seat.is-preselected').forEach(function (seat) {
            seat.classList.remove('is-preselected');
            seat.classList.add('is-selected');
            selected.add(seat.getAttribute('data-seat-id'));
        });
        refresh();

        if (form) {
            form.addEventListener('submit', function (event) {
                if (selected.size === 0) { event.preventDefault(); }
            });
        }
    }

    // ---- Hold countdown -------------------------------------------------
    var timer = document.getElementById('countdown');
    if (timer) {
        var left = parseInt(timer.getAttribute('data-seconds') || '0', 10);
        var payButton = document.getElementById('pay-button');
        var tick = function () {
            if (left <= 0) {
                timer.textContent = '00:00 - hold expired';
                timer.classList.add('expired');
                if (payButton) { payButton.disabled = true; }
                var note = document.getElementById('hold-expired-note');
                if (note) { note.style.display = 'block'; }
                return;
            }
            var minutes = Math.floor(left / 60);
            var seconds = left % 60;
            timer.textContent = (minutes < 10 ? '0' : '') + minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
            left -= 1;
            window.setTimeout(tick, 1000);
        };
        tick();
    }

    // ---- Confirm before destructive actions ------------------------------
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // ---- Auto-submit filter selects --------------------------------------
    document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () {
            if (select.form) { select.form.submit(); }
        });
    });
})();
