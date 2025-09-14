<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Theme Toggler
    const themeToggleBtn = document.getElementById('theme-toggle');
    const lightIcon = document.getElementById('theme-toggle-light-icon');
    const darkIcon = document.getElementById('theme-toggle-dark-icon');

    if (themeToggleBtn) {
        // Set initial icon visibility
        if (localStorage.getItem('theme') === 'light') {
            darkIcon.classList.remove('hidden');
        } else {
            lightIcon.classList.remove('hidden');
        }
        
        themeToggleBtn.addEventListener('click', () => {
            lightIcon.classList.toggle('hidden');
            darkIcon.classList.toggle('hidden');
            if (localStorage.getItem('theme') === 'light') {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            } else {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            }
        });
    }

    // FIX: Only run Chart.js code if the chart canvases exist on the page
    const registrationsChartCanvas = document.getElementById('registrationsChart');
    const potStatusChartCanvas = document.getElementById('potStatusChart');

    if (registrationsChartCanvas && potStatusChartCanvas) {
        // Chart.js Configuration
        const chartConfig = {
            fontColor: '#9CA3AF',
            gridColor: '#374151',
        };

        // Weekly Registrations Chart (Bar)
        new Chart(registrationsChartCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: <?= isset($weekly_registrations) ? json_encode(array_keys($weekly_registrations)) : '[]' ?>,
                datasets: [{
                    label: 'New Users',
                    data: <?= isset($weekly_registrations) ? json_encode(array_values($weekly_registrations)) : '[]' ?>,
                    backgroundColor: 'rgba(59, 130, 246, 0.5)',
                    borderColor: 'rgba(59, 130, 246, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                 scales: {
                    y: { ticks: { color: chartConfig.fontColor }, grid: { color: chartConfig.gridColor } },
                    x: { ticks: { color: chartConfig.fontColor }, grid: { color: chartConfig.gridColor } }
                },
                plugins: { legend: { labels: { color: chartConfig.fontColor } } }
            }
        });

        // Pot Status Distribution (Doughnut)
        new Chart(potStatusChartCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: <?= isset($pot_status_distribution) ? json_encode(array_keys($pot_status_distribution)) : '[]' ?>,
                datasets: [{
                    data: <?= isset($pot_status_distribution) ? json_encode(array_values($pot_status_distribution)) : '[]' ?>,
                    backgroundColor: ['#10B981', '#F59E0B', '#6366F1'],
                    borderColor: '#1F2937',
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'top', labels: { color: chartConfig.fontColor } } }
            }
        });
    }
</script>
</body>
</html>

