/* ADJIA admin : menu latéral (offcanvas, groupes repliables, recherche) et notifications (SweetAlert2). */
(function () {
    'use strict';

    var sidebar = document.getElementById('adm-sidebar');

    /* ---- Offcanvas mobile ---- */
    var backdrop = document.querySelector('.adm-sidebar-backdrop');
    var openers = document.querySelectorAll('[data-adm-open]');
    var lastOpener = null;

    function setOpen(open) {
        if (!sidebar) { return; }
        sidebar.classList.toggle('is-open', open);
        if (backdrop) { backdrop.classList.toggle('is-open', open); }
        openers.forEach(function (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); });
        if (open) {
            var first = sidebar.querySelector('#adm-menu-search');
            if (first) { first.focus(); }
        } else if (lastOpener) {
            lastOpener.focus();
        }
    }

    openers.forEach(function (b) { b.addEventListener('click', function () { lastOpener = b; setOpen(true); }); });
    document.querySelectorAll('[data-adm-close]').forEach(function (b) { b.addEventListener('click', function () { setOpen(false); }); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('is-open')) { setOpen(false); }
    });

    /* ---- Groupes repliables ---- */
    function setGroup(toggle, expanded) {
        var panel = document.getElementById(toggle.getAttribute('aria-controls'));
        toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        if (panel) { panel.hidden = !expanded; }
    }

    document.querySelectorAll('.adm-menu__toggle').forEach(function (t) {
        t.addEventListener('click', function () { setGroup(t, t.getAttribute('aria-expanded') !== 'true'); });
    });

    /* ---- Recherche rapide dans le menu ---- */
    var search = document.getElementById('adm-menu-search');
    var empty = document.getElementById('adm-menu-empty');
    var saved = null;

    function norm(s) { return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }

    function filter() {
        var q = norm(search.value.trim());
        var groups = document.querySelectorAll('[data-adm-group]');
        if (saved === null) {
            saved = Array.prototype.map.call(groups, function (g) {
                return g.querySelector('.adm-menu__toggle').getAttribute('aria-expanded') === 'true';
            });
        }
        var total = 0;
        groups.forEach(function (g, i) {
            var toggle = g.querySelector('.adm-menu__toggle');
            var links = g.querySelectorAll(':scope > ul > li');
            var hits = 0;
            links.forEach(function (li) {
                var match = q === '' || norm(li.firstElementChild.textContent).indexOf(q) !== -1;
                li.hidden = !match;
                if (match) { hits++; }
            });
            g.hidden = q !== '' && hits === 0 && norm(toggle.textContent).indexOf(q) === -1;
            if (q !== '' && hits === 0 && !g.hidden) { links.forEach(function (li) { li.hidden = false; }); hits = links.length; }
            setGroup(toggle, q === '' ? saved[i] : hits > 0);
            total += hits;
        });
        document.querySelectorAll('#adm-menu > li:not([data-adm-group])').forEach(function (li) {
            var match = q === '' || norm(li.textContent).indexOf(q) !== -1;
            li.hidden = !match;
            if (match) { total++; }
        });
        if (empty) { empty.hidden = q === '' || total > 0; }
        if (q === '') { saved = null; }
    }

    if (search) { search.addEventListener('input', filter); }

    /* ---- Listes de filtres qui se valident au changement (data-auto-submit) ---- */
    document.querySelectorAll('select[data-auto-submit]').forEach(function (s) {
        s.addEventListener('change', function () { if (s.form) { s.form.submit(); } });
    });

    /* ---- Notifications (SweetAlert2) ---- */
    var node = document.getElementById('adm-flash');
    if (node && window.Swal) {
        var flash = {};
        try { flash = JSON.parse(node.textContent); } catch (e) { flash = {}; }
        var toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 5000, timerProgressBar: true, showCloseButton: true });
        var queue = [];
        ['success', 'error', 'info', 'warning'].forEach(function (type) { if (flash[type]) { queue.push({ icon: type, title: flash[type] }); } });
        (flash.errors || []).forEach(function (m) { queue.push({ icon: 'error', title: m }); });
        queue.slice(0, 4).forEach(function (t, i) { setTimeout(function () { toast.fire(t); }, i * 250); });
    }
})();
