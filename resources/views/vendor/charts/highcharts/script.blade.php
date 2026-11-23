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
            window.{{ $chart->id }} = new Highcharts.Chart("{{ $chart->id }}", {
                series: data,
                {!! $chart->formatOptions(false, true) !!}
            });
        };

        resolveHighcharts(0)
            .then(renderChart)
            .catch(function (error) {
                console.error('Unable to load Highcharts for chart {{ $chart->id }}', error);
            });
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
