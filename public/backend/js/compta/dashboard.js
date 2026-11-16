/* Tableau de bord Comptabilité : produits et charges par mois (Chart.js ; les données viennent du serveur, jamais calculées ici). */
(function () {
    'use strict';

    var node = document.getElementById('cpt-data');
    var canvas = document.getElementById('chart-mois');
    if (!node || !canvas || !window.Chart) { return; }
    var data;
    try { data = JSON.parse(node.textContent); } catch (e) { return; }

    var nf = new Intl.NumberFormat('fr-FR');
    Chart.defaults.font.family = '"DM Sans", system-ui, sans-serif';
    Chart.defaults.color = '#5B6066';

    new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: data.mois.map(function (m) { return m.label; }),
            datasets: [
                { label: 'Produits (FCFA)', data: data.mois.map(function (m) { return m.produits; }), backgroundColor: '#2B7A1A', borderRadius: 4 },
                { label: 'Charges (FCFA)', data: data.mois.map(function (m) { return m.charges; }), backgroundColor: '#C62828', borderRadius: 4 }
            ]
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { tooltip: { callbacks: { label: function (c) { return c.dataset.label.replace(' (FCFA)', '') + ' : ' + nf.format(c.parsed.y) + ' FCFA'; } } } },
            scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return nf.format(v); } } } }
        }
    });
}());
