<script>
        (function() {
            // Clicking a page row opens that page's detail (unless the click was on a link).
            document.querySelectorAll('.ga-row-link').forEach(function(row) {
                row.addEventListener('click', function(e) {
                    if (e.target.closest('a')) {
                        return;
                    }
                    window.location = row.getAttribute('data-href');
                });
            });

            // "Custom" button: show/hide the date range form.
            var customToggle = document.getElementById('ga-custom-toggle');
            var customRange = document.getElementById('ga-custom-range');
            if (customToggle && customRange) {
                customToggle.addEventListener('click', function() {
                    customRange.hidden = !customRange.hidden;
                    customToggle.setAttribute('aria-expanded', customRange.hidden ? 'false' : 'true');
                    if (!customRange.hidden) {
                        document.getElementById('ga-start').focus();
                    }
                });
                // The "to" date cannot be before "from".
                var startInput = document.getElementById('ga-start');
                var endInput = document.getElementById('ga-end');
                var syncMin = function() {
                    endInput.min = startInput.value || startInput.min;
                };
                startInput.addEventListener('change', syncMin);
                syncMin();
            }

            // Quick search in the CTA tables.
            document.querySelectorAll('[data-ga-search]').forEach(function(input) {
                var table = document.getElementById(input.getAttribute('data-ga-search'));
                if (!table) {
                    return;
                }
                input.addEventListener('input', function() {
                    var q = input.value.toLowerCase().trim();
                    table.querySelectorAll('tbody tr[data-search]').forEach(function(tr) {
                        tr.style.display = !q || tr.getAttribute('data-search').indexOf(q) !== -1 ? '' : 'none';
                    });
                });
            });

            // Trend chart: this period vs the previous one (aligned by day number). Chart.js v2.
            var trendCanvas = document.getElementById('chart-ga-trend');
            if (trendCanvas && window.Chart) {
                var trend = @json($trend ? $trend['chart'] : null);
                var fmt = function(d) {
                    var p = d.split('-');
                    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                    return parseInt(p[2], 10) + ' ' + months[parseInt(p[1], 10) - 1];
                };
                var mutedColor = '#898781';
                var gridColor = '#e1e0d9';

                new Chart(trendCanvas.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: trend.labels.map(fmt),
                        datasets: [{
                            label: 'This period',
                            data: trend.current,
                            fill: true,
                            backgroundColor: 'rgba(42, 120, 214, 0.10)',
                            borderColor: '#2a78d6',
                            borderWidth: 2,
                            pointRadius: 0,
                            pointHoverRadius: 4,
                            pointHitRadius: 12,
                            lineTension: 0.25
                        }, {
                            label: 'Previous period',
                            data: trend.previous,
                            fill: false,
                            borderColor: '#c3c2b7',
                            borderDash: [5, 4],
                            borderWidth: 2,
                            pointRadius: 0,
                            pointHoverRadius: 4,
                            pointHitRadius: 12,
                            lineTension: 0.25
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        legend: {
                            display: false
                        },
                        tooltips: {
                            mode: 'index',
                            intersect: false,
                            backgroundColor: '#ffffff',
                            titleFontColor: '#0b0b0b',
                            bodyFontColor: '#52514e',
                            borderColor: '#e1e0d9',
                            borderWidth: 1,
                            callbacks: {
                                title: function() {
                                    return '';
                                },
                                label: function(item) {
                                    var date = item.datasetIndex === 0 ? trend.labels[item.index] : trend.previous_dates[item.index];
                                    return fmt(date) + ': ' + Number(item.yLabel).toLocaleString() + ' views';
                                }
                            }
                        },
                        scales: {
                            xAxes: [{
                                gridLines: {
                                    display: false
                                },
                                ticks: {
                                    fontColor: mutedColor,
                                    maxTicksLimit: 8
                                }
                            }],
                            yAxes: [{
                                gridLines: {
                                    color: gridColor,
                                    drawBorder: false,
                                    zeroLineColor: gridColor
                                },
                                ticks: {
                                    beginAtZero: true,
                                    precision: 0,
                                    fontColor: mutedColor
                                }
                            }]
                        }
                    }
                });
            }
        })();
    </script>
