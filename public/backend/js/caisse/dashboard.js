/* Tableau de bord Caisse : graphiques Chart.js (données injectées par le serveur dans #caisse-data, jamais calculées ici). */
(function () {
    'use strict';

    var node = document.getElementById('caisse-data');
    if (!node || !window.Chart) { return; }
    var data;
    try { data = JSON.parse(node.textContent); } catch (e) { return; }

    var PALETTE = ['#986848', '#7E5331', '#2B7A1A', '#C62828', '#F0A750', '#1B5E8C', '#5B6066'];
    var nf = new Intl.NumberFormat('fr-FR');
    Chart.defaults.font.family = '"DM Sans", system-ui, sans-serif';
    Chart.defaults.color = '#5B6066';

    var jours = document.getElementById('chart-jours');
    if (jours && data.jours.length) {
        new Chart(jours.getContext('2d'), {
            type: 'bar',
            data: { labels: data.jours.map(function (j) { return j.label; }), datasets: [{ label: 'Ventes (FCFA)', data: data.jours.map(function (j) { return j.total; }), backgroundColor: '#986848', borderRadius: 4 }] },
            options: {
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return nf.format(c.parsed.y) + ' FCFA'; } } } },
                scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return nf.format(v); } } } }
            }
        });
    }

    var modes = document.getElementById('chart-modes');
    var cles = Object.keys(data.modes || {});
    if (modes && cles.length) {
        new Chart(modes.getContext('2d'), {
            type: 'doughnut',
            data: { labels: cles, datasets: [{ data: cles.map(function (k) { return data.modes[k]; }), backgroundColor: cles.map(function (_, i) { return PALETTE[i % PALETTE.length]; }), borderWidth: 2 }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return c.label + ' : ' + nf.format(c.parsed) + ' FCFA'; } } } } }
        });
    }
}());
