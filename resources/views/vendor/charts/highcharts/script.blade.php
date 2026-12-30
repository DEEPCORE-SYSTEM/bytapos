<script {!! $chart->displayScriptAttributes() !!}>
    function {{ $chart->id }}_create(data) {
        const resolveHighcharts = function (attempt) {
            if (typeof window.loadHighcharts === 'function') {
                return window.loadHighcharts();
            }

            if (typeof window.Highcharts !== 'undefined') {
                return Promise.resolve(window.Highcharts);
            }

            if (attempt >= 40) {
                return Promise.reject(new Error('Highcharts loader not available'));
            }

            return new Promise(function (resolve) {
                setTimeout(resolve, 50);
            }).then(function () {
                return resolveHighcharts(attempt + 1);
            });
        };

        const renderChart = function (Highcharts) {
            {{ $chart->id }}_rendered = true;
            document.getElementById("{{ $chart->id }}_loader").style.display = 'none';
            const options = {
                series: data,
                {!! $chart->formatOptions(false, true) !!}
            };
            @if (!empty($deferOnDashboard))
            const observeWidth = typeof ResizeObserver === 'function';
            if (observeWidth) options.chart = { ...options.chart, reflow: false };
            @endif
            window.{{ $chart->id }} = new Highcharts.Chart("{{ $chart->id }}", options);
            @if (!empty($deferOnDashboard))
            if (observeWidth) observeDashboardChart(Highcharts, window.{{ $chart->id }});
            @endif
        };

        @if (!empty($deferOnDashboard))
        init_when_visible('#{{ $chart->id }}_loader', function () {
            resolveHighcharts(0)
                .then(function (Highcharts) {
                    queueDashboardRender(function () { renderChart(Highcharts); });
                })
                .catch(function (error) {
                    console.error('Unable to load Highcharts for chart {{ $chart->id }}', error);
                });
        });
        @else
        resolveHighcharts(0)
            .then(renderChart)
            .catch(function (error) {
                console.error('Unable to load Highcharts for chart {{ $chart->id }}', error);
            });
        @endif
    }
    @if ($chart->api_url)
    let {{ $chart->id }}_refresh = function (url) {
        document.getElementById("{{ $chart->id }}").style.display = 'none';
        document.getElementById("{{ $chart->id }}_loader").style.display = 'flex';
        if (typeof url !== 'undefined') {
            {{ $chart->id }}_api_url = url;
        }
        fetch({{ $chart->id }}_api_url)
            .then(data => data.json())
            .then(data => {
                document.getElementById("{{ $chart->id }}_loader").style.display = 'none';
                document.getElementById("{{ $chart->id }}").style.display = 'block';
                {{ $chart->id }}.update({series: data});
            });
    };
    @endif
    @include('charts::init')
</script>
