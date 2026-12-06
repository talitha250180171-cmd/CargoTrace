{{-- Weather at the shipment's current position (Open-Meteo). Informational only. --}}
<div id="weather-card" class="bg-white p-5 rounded shadow-sm mt-5"
     data-url="{{ route('shipments.weather', $shipment->id) }}">
    <h2 class="font-bold text-lg mb-1">Weather at Current Position</h2>
    <p class="text-xs text-slate-500 mb-4">
        Informational only. Weather is not used to predict or explain shipment delays.
    </p>

    <div id="weather-body" class="text-sm text-slate-600">Loading weather data...</div>

    <p class="text-xs text-slate-400 mt-3">
        Weather data by
        <a href="https://open-meteo.com/" target="_blank" rel="noopener" class="underline">Open-Meteo.com</a>
        (CC BY 4.0)
    </p>
</div>

<script>
(function () {
    var card = document.getElementById('weather-card');
    if (!card) { return; }
    var body = document.getElementById('weather-body');

    function show(text) { body.textContent = text; }

    function row(label, value) {
        var p = document.createElement('p');
        var strong = document.createElement('strong');
        strong.textContent = label + ': ';
        p.appendChild(strong);
        p.appendChild(document.createTextNode(value));
        return p;
    }

    fetch(card.dataset.url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (response) {
            if (!response.ok) { throw new Error('HTTP ' + response.status); }
            return response.json();
        })
        .then(function (data) {
            if (!data.available) {
                show(data.message || 'Weather data is currently unavailable.');
                return;
            }

            body.textContent = '';
            body.appendChild(row('Location', data.location || '-'));
            body.appendChild(row('Conditions', data.condition || '-'));
            body.appendChild(row('Temperature', data.temperature_c + ' °C'));
            if (data.wind_speed_kmh !== null) { body.appendChild(row('Wind', data.wind_speed_kmh + ' km/h')); }
            if (data.precipitation_mm !== null) { body.appendChild(row('Precipitation', data.precipitation_mm + ' mm')); }
            if (data.observed_at) { body.appendChild(row('Observed', data.observed_at)); }
        })
        .catch(function () {
            show('Weather data is currently unavailable.');
        });
})();
</script>
