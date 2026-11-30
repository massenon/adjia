/* Tableau de bord Facturation : graphiques Chart.js (données injectées dans #fact-data, jamais calculées ici). */
(function () {
    'use strict';

    var node = document.getElementById('fact-data');
    if (!node || !window.Chart) { return; }
    var data;
    try { data = JSON.parse(node.textContent); } catch (e) { return; }

    var PALETTE = ['#986848', '#7E5331', '#2B7A1A', '#C62828', '#F0A750', '#1B5E8C', '#5B6066'];
    var nf = new Intl.NumberFormat('fr-FR');
    Chart.defaults.font.family = '"DM Sans", system-ui, sans-serif';
    Chart.defaults.color = '#5B6066';

    function ctx(id) { var c = document.getElementById(id); return c ? c.getContext('2d') : null; }

    var mois = ctx('chart-mois');
    if (mois) {
        new Chart(mois, {
            type: 'bar',
            data: {
                labels: data.mois.map(function (m) { return m.label; }),
                datasets: [
                    { label: 'Pro forma émises (FCFA)', data: data.mois.map(function (m) { return m.facture; }), backgroundColor: '#986848', borderRadius: 4 },
                    { label: 'Encaissé (FCFA)', data: data.mois.map(function (m) { return m.encaisse; }), backgroundColor: '#2B7A1A', borderRadius: 4 }
                ]
            },
            options: {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { tooltip: { callbacks: { label: function (c) { return c.dataset.label.replace(' (FCFA)', '') + ' : ' + nf.format(c.parsed.y) + ' FCFA'; } } } },
                scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return nf.format(v); } } } }
            }
        });
    }

    function donut(id, valeurs, suffixe) {
        var c = ctx(id);
        var cles = Object.keys(valeurs);
        if (!c || !cles.length) { return; }
        new Chart(c, {
            type: 'doughnut',
            data: { labels: cles, datasets: [{ data: cles.map(function (k) { return valeurs[k]; }), backgroundColor: PALETTE, borderWidth: 2 }] },
            options: {
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: function (x) { return x.label + ' : ' + nf.format(x.parsed) + suffixe; } } } }
            }
        });
    }
    donut('chart-modes', data.modes, ' FCFA');
    donut('chart-statuts', data.statuts, '');
}());
