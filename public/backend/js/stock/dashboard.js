/* Tableau de bord Stock : graphiques Chart.js (données injectées dans #stock-data, jamais calculées ici). */
(function () {
    'use strict';

    var node = document.getElementById('stock-data');
    if (!node || !window.Chart) { return; }
    var data;
    try { data = JSON.parse(node.textContent); } catch (e) { return; }

    var PALETTE = ['#986848', '#7E5331', '#2B7A1A', '#C62828', '#F0A750', '#1B5E8C', '#5B6066'];
    var nf = new Intl.NumberFormat('fr-FR');
    Chart.defaults.font.family = '"DM Sans", system-ui, sans-serif';
    Chart.defaults.color = '#5B6066';
    function ctx(id) { var c = document.getElementById(id); return c ? c.getContext('2d') : null; }
    function fcfa(v) { return nf.format(v) + ' FCFA'; }

    var cat = ctx('chart-categories');
    if (cat) {
        var libelles = Object.keys(data.categories);
        new Chart(cat, {
            type: 'doughnut',
            data: { labels: libelles, datasets: [{ data: libelles.map(function (k) { return data.categories[k]; }), backgroundColor: libelles.map(function (_, i) { return PALETTE[i % PALETTE.length]; }) }] },
            options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: function (c) { return c.label + ' : ' + fcfa(c.parsed); } } } } }
        });
    }

    var flux = ctx('chart-flux');
    if (flux) {
        new Chart(flux, {
            type: 'bar',
            data: {
                labels: data.flux.map(function (j) { return j.jour.slice(8, 10) + '/' + j.jour.slice(5, 7); }),
                datasets: [
                    { label: 'Entrées (FCFA)', data: data.flux.map(function (j) { return j.entrees; }), backgroundColor: '#2B7A1A', borderRadius: 3 },
                    { label: 'Sorties (FCFA)', data: data.flux.map(function (j) { return j.sorties; }), backgroundColor: '#C62828', borderRadius: 3 }
                ]
            },
            options: {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: { x: { ticks: { maxTicksLimit: 10 } }, y: { beginAtZero: true, ticks: { callback: function (v) { return nf.format(v); } } } },
                plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: function (c) { return c.dataset.label.replace(' (FCFA)', '') + ' : ' + fcfa(c.parsed.y); } } } }
            }
        });
    }
}());
