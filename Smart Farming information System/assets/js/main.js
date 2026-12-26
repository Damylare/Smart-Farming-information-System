/**
 * Smart Farming Information System (SFIS) Core JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Auto-dismiss alert notifications after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.6s ease';
            setTimeout(() => {
                alert.remove();
            }, 600);
        }, 5000);
    });

    // 2. Initialize Weather Fetching
    const weatherWidget = document.getElementById('weather-widget-container');
    if (weatherWidget) {
        // Read location coordinates injected by PHP from user data or defaults
        const defaultLat = parseFloat(weatherWidget.dataset.defaultLat || '6.5244');
        const defaultLon = parseFloat(weatherWidget.dataset.defaultLon || '3.3792');
        const locationName = weatherWidget.dataset.locationName || 'Lagos, Nigeria';

        // Check if browser geolocation is available and use it, otherwise fall back to profile default
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const lat = position.coords.latitude;
                    const lon = position.coords.longitude;
                    fetchWeather(lat, lon, 'Your Farm Location');
                },
                (error) => {
                    console.log('Geolocation denied or unavailable. Using default: ' + locationName);
                    fetchWeather(defaultLat, defaultLon, locationName);
                }
            );
        } else {
            fetchWeather(defaultLat, defaultLon, locationName);
        }
    }

    // 3. Dynamic Calculation on Crop Inputs/Harvests forms
    const inputCost = document.getElementById('input_cost');
    const inputQty = document.getElementById('input_quantity');
    if (inputCost && inputQty) {
        // Simple real-time cost calculation indicator (if needed)
        const calcDisplay = document.createElement('small');
        calcDisplay.style.display = 'block';
        calcDisplay.style.color = 'var(--text-secondary)';
        calcDisplay.style.marginTop = '0.25rem';
        inputCost.parentNode.appendChild(calcDisplay);

        const updateCostDisplay = () => {
            const costVal = parseFloat(inputCost.value) || 0;
            if (costVal > 0) {
                calcDisplay.textContent = `Total input cost: ₦${costVal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
            } else {
                calcDisplay.textContent = '';
            }
        };

        inputCost.addEventListener('input', updateCostDisplay);
    }
});

/**
 * Fetch weather from Open-Meteo API
 */
async function fetchWeather(lat, lon, locationLabel) {
    const tempEl = document.getElementById('weather-temp');
    const descEl = document.getElementById('weather-desc');
    const locEl = document.getElementById('weather-location-label');
    const windEl = document.getElementById('weather-wind');
    const humidityEl = document.getElementById('weather-humidity');
    const rainEl = document.getElementById('weather-rain');

    try {
        // Fetch current weather and basic variables from Open-Meteo
        const url = `https://api.open-meteo.com/v1/forecast?latitude=${lat}&longitude=${lon}&current_weather=true&hourly=relativehumidity_2m,precipitation_probability&timezone=auto`;
        const response = await fetch(url);
        
        if (!response.ok) throw new Error('Weather API request failed');
        
        const data = await response.json();
        const current = data.current_weather;
        
        if (!current) throw new Error('No weather data returned');

        // Extract temperature and wind speed
        const temp = Math.round(current.temperature);
        const windSpeed = current.windspeed;
        const weatherCode = current.weathercode;

        // Interpret weather code
        const weatherInfo = interpretWeatherCode(weatherCode);

        // Update DOM elements
        if (tempEl) tempEl.textContent = temp;
        if (descEl) descEl.textContent = `${weatherInfo.icon} ${weatherInfo.description}`;
        if (locEl) locEl.textContent = locationLabel;
        if (windEl) windEl.textContent = `${windSpeed} km/h`;
        
        // Approximate relative humidity and rain probability from hourly data if available
        if (data.hourly && data.hourly.relativehumidity_2m) {
            // Get current hour index
            const currentHour = new Date().getHours();
            const humidity = data.hourly.relativehumidity_2m[currentHour] || 'N/A';
            const rainProb = data.hourly.precipitation_probability ? data.hourly.precipitation_probability[currentHour] : 0;
            
            if (humidityEl) humidityEl.textContent = `${humidity}%`;
            if (rainEl) rainEl.textContent = `${rainProb}%`;
        }

    } catch (error) {
        console.error('Error fetching weather data:', error);
        // Fallback displays for offline testing or blocked requests
        if (tempEl) tempEl.textContent = '--';
        if (descEl) descEl.textContent = '⚠️ Weather Offline';
        if (locEl) locEl.textContent = locationLabel;
    }
}

/**
 * Interpret Open-Meteo WMO weather codes
 * Reference: https://open-meteo.com/en/docs
 */
function interpretWeatherCode(code) {
    const codes = {
        0: { description: 'Sunny / Clear', icon: '☀️' },
        1: { description: 'Mainly Clear', icon: '🌤️' },
        2: { description: 'Partly Cloudy', icon: '⛅' },
        3: { description: 'Overcast', icon: '☁️' },
        45: { description: 'Foggy', icon: '🌫️' },
        48: { description: 'Depositing Rime Fog', icon: '🌫️' },
        51: { description: 'Light Drizzle', icon: '🌧️' },
        53: { description: 'Moderate Drizzle', icon: '🌧️' },
        55: { description: 'Dense Drizzle', icon: '🌧️' },
        61: { description: 'Slight Rain', icon: '🌧️' },
        63: { description: 'Moderate Rain', icon: '🌧️' },
        65: { description: 'Heavy Rain', icon: '🌧️' },
        80: { description: 'Slight Rain Showers', icon: '🌧️' },
        81: { description: 'Moderate Rain Showers', icon: '🌧️' },
        82: { description: 'Violent Rain Showers', icon: '⛈️' },
        95: { description: 'Thunderstorm', icon: '⛈️' },
        96: { description: 'Thunderstorm with Hail', icon: '⛈️' },
        99: { description: 'Severe Thunderstorm', icon: '⛈️' }
    };

    return codes[code] || { description: 'Cloudy', icon: '☁️' };
}
