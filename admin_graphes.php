<?php
/* Variable attendue : $stats (résultat de stats_par_jour()) */
$js = fn($v) => json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
?>
<section class="bg-gray-950 p-6 rounded-xl border border-gray-800 shadow-xl">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-gray-900/60 p-4 rounded-lg border border-gray-800/80">
            <h3 class="text-sm font-semibold text-gray-400 mb-4 uppercase tracking-wider"><?= tae('ch_titre_ca') ?></h3>
            <div class="relative h-64 w-full"><canvas id="salesChart"></canvas></div>
        </div>
        <div class="bg-gray-900/60 p-4 rounded-lg border border-gray-800/80">
            <h3 class="text-sm font-semibold text-gray-400 mb-4 uppercase tracking-wider"><?= tae('ch_titre_vol') ?></h3>
            <div class="relative h-64 w-full"><canvas id="volumeChart"></canvas></div>
        </div>
    </div>
    <p class="text-xs text-gray-500 mt-4"><?= tae('ch_hint') ?></p>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    const labels = <?= $js($stats['labels']) ?>;
    const volumes = { cours: <?= $js($stats['cours']['n']) ?>, livrees: <?= $js($stats['livrees']['n']) ?>, annulees: <?= $js($stats['annulees']['n']) ?> };
    const ca      = { cours: <?= $js($stats['cours']['ca']) ?>, livrees: <?= $js($stats['livrees']['ca']) ?>, annulees: <?= $js($stats['annulees']['ca']) ?> };
    const T = {
        cours: <?= $js(ta('ch_cours')) ?>, livrees: <?= $js(ta('ch_livrees')) ?>, annulees: <?= $js(ta('ch_annulees')) ?>,
        caValide: <?= $js(ta('ch_ca_valide')) ?>, caSelect: <?= $js(ta('ch_ca_select', '%s')) ?>, aucun: <?= $js(ta('ch_aucun')) ?>
    };
    const grille = { color: 'rgba(75, 85, 99, 0.25)' }, texte = { color: '#9ca3af' };

    const salesChart = new Chart(document.getElementById('salesChart'), {
        type: 'line',
        data: { labels, datasets: [{ label: T.caValide, data: [...ca.livrees], borderColor: '#ec4899', backgroundColor: 'rgba(236,72,153,0.1)', tension: 0.3, fill: true }] },
        options: { responsive: true, maintainAspectRatio: false,
            plugins: { legend: { labels: texte } },
            scales: { x: { grid: grille, ticks: texte }, y: { beginAtZero: true, grid: grille, ticks: texte } } }
    });

    function recalculerCA(chart) {
        let total = new Array(labels.length).fill(0), actifs = [];
        chart.data.datasets.forEach((d, i) => {
            if (chart.isDatasetVisible(i)) {
                total = total.map((v, j) => v + ca[d.cle][j]);
                actifs.push(T[d.cle]);
            }
        });
        salesChart.data.datasets[0].label = T.caSelect.replace('%s', actifs.length ? actifs.join(' + ') : T.aucun);
        salesChart.data.datasets[0].data = total;
        salesChart.update();
    }

    new Chart(document.getElementById('volumeChart'), {
        type: 'bar',
        data: { labels, datasets: [
            { label: T.cours,    data: volumes.cours,    backgroundColor: '#eab308', borderRadius: 4, cle: 'cours' },
            { label: T.livrees,  data: volumes.livrees,  backgroundColor: '#3b82f6', borderRadius: 4, cle: 'livrees' },
            { label: T.annulees, data: volumes.annulees, backgroundColor: '#ef4444', borderRadius: 4, cle: 'annulees' }
        ] },
        options: { responsive: true, maintainAspectRatio: false,
            plugins: { legend: { labels: texte, onClick(e, item, legend) {
                Chart.defaults.plugins.legend.onClick.call(this, e, item, legend);   // masque / affiche le statut
                recalculerCA(legend.chart);                                          // puis recalcule le CA
            } } },
            scales: { x: { grid: grille, ticks: texte }, y: { beginAtZero: true, grid: grille, ticks: { color: '#9ca3af', precision: 0 } } } }
    });
})();
</script>
