/* Tableau de bord ADJIA : graphiques Chart.js (données injectées dans #adm-dashboard-data). */
(function () {
    'use strict';

    var node = document.getElementById('adm-dashboard-data');
    if (!node || !window.Chart) { return; }
    var data;
    try { data = JSON.parse(node.textContent); } catch (e) { return; }

    var PRIMARY = '#986848';
    var PALETTE = ['#986848', '#7E5331', '#2B7A1A', '#C62828', '#F0A750', '#1B5E8C', '#EC749D', '#5B6066'];
    var nf = new Intl.NumberFormat('fr-FR');
    Chart.defaults.font.family = '"DM Sans", system-ui, sans-serif';
    Chart.defaults.color = '#5B6066';

    function canvas(id) { var c = document.getElementById(id); return c ? c.getContext('2d') : null; }

    var ventes = canvas('chartVentes');
    if (ventes) {
        new Chart(ventes, {
            data: {
                labels: data.ventes.labels,
                datasets: [
                    { type: 'bar', label: 'Chiffre d’affaires (FCFA)', data: data.ventes.ca, backgroundColor: PRIMARY, borderRadius: 4, yAxisID: 'y' },
                    { type: 'line', label: 'Commandes', data: data.ventes.commandes, borderColor: '#7E5331', backgroundColor: '#7E5331', tension: .3, yAxisID: 'y1' }
                ]
            },
            options: {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: { beginAtZero: true, ticks: { callback: function (v) { return nf.format(v); } } },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 } }
                },
                plugins: { tooltip: { callbacks: { label: function (c) { return c.dataset.label + ' : ' + nf.format(c.parsed.y); } } } }
            }
        });
    }

    var statuts = canvas('chartStatuts');
    if (statuts) {
        new Chart(statuts, {
            type: 'doughnut',
            data: { labels: data.statuts.labels, datasets: [{ data: data.statuts.values, backgroundColor: PALETTE, borderWidth: 2 }] },
            options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
        });
    }

    var clics = canvas('chartClics');
    if (clics) {
        new Chart(clics, {
            type: 'line',
            data: {
                labels: data.clics.labels,
                datasets: [
                    { label: 'WhatsApp', data: data.clics.whatsapp, borderColor: '#2B7A1A', backgroundColor: '#2B7A1A', tension: .3 },
                    { label: 'Appels', data: data.clics.appel, borderColor: PRIMARY, backgroundColor: PRIMARY, tension: .3 }
                ]
            },
            options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }
})();
