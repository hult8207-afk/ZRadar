// =========================
// CLOCK
// =========================

function updateClock() {

    const now = new Date();

    document.getElementById("clock").textContent =
        now.toLocaleTimeString("sv-SE", {
            hour: "2-digit",
            minute: "2-digit"
        });

}

updateClock();
setInterval(updateClock, 1000);


// =========================
// WEATHER
// =========================

async function loadWeather() {

    try {

        const location =
            localStorage.getItem("weatherLocation") || "ostersund";

        const response = await fetch(
            "api/current_weather.php?location=" + location
        );

        const weather = await response.json();

        document.getElementById("weather-summary").innerHTML = `
            <span style="font-size:20px">${weather.current.emoji}</span>
            <span style="margin-left:6px;font-weight:600;">
                ${weather.current.temperature}&deg;
            </span>
            <span style="margin-left:10px;font-size:13px;color:#666;">
                ${weather.location} ▼
            </span>
        `;

        let forecast = "";

        weather.forecast.forEach(hour => {

            forecast += `

                <div class="weather-hour">

                    <span>${hour.time}</span>

                    <span>${hour.emoji}</span>

                    <span>${hour.temperature}&deg;</span>

                </div>

            `;

        });

        document.getElementById("weather-popup").innerHTML = `

            <div class="weather-title">

                ${weather.location}

            </div>

            <div class="weather-big">

                ${weather.current.emoji}
                ${weather.current.temperature}&deg;

            </div>

            <div class="weather-details">

                <div>

                    <span>💨 Vind</span>

                    <span>${weather.current.wind} m/s</span>

                </div>

                <div>

                    <span>💧 Luftfuktighet</span>

                    <span>${weather.current.humidity}%</span>

                </div>

                <div>

                    <span>☔ Regnrisk</span>

                    <span>${weather.current.precipitation_probability}%</span>

                </div>

            </div>

            <hr>

            ${forecast}

            <hr>

            <div class="weather-footer">

                <div>Byt ort...</div>

                <small>

                    Källa: SMHI

                    <br>

                    Uppdaterad ${weather.updated}

                </small>

            </div>

        `;

    }

    catch (error) {

        console.error(error);

    }

}

loadWeather();

function showLayer(name){

    if(!map.hasLayer(layers[name]))
        map.addLayer(layers[name]);

}

function hideLayer(name){

    if(map.hasLayer(layers[name]))
        map.removeLayer(layers[name]);

}

function toggleLayer(name){

    if(map.hasLayer(layers[name])){

        map.removeLayer(layers[name]);

    }else{

        map.addLayer(layers[name]);

    }

}

// =========================
// MAP LAYERS
// =========================

const layers = {

    busStops: L.layerGroup(),

    busRoutes: L.layerGroup(),

    police: L.layerGroup(),

    weather: L.layerGroup(),

    traffic: L.layerGroup(),

    news: L.layerGroup()

};

// =========================
// MAP
// =========================

const map = L.map("map").setView([63.1767, 14.6361], 8);

L.tileLayer(
    "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
    {
        attribution: "© OpenStreetMap contributors"
    }
).addTo(map);

L.marker([63.1767, 14.6361])
.addTo(map)
.bindPopup("<b>Östersund</b><br>ZRadar starts here.");

// =========================
// TRANSPORT - BUS STOPS
// =========================

async function loadBusStops() {

    try {

        const response = await fetch("data/netex/generated/stops.json");

        const stops = await response.json();

        console.log("Loaded", stops.length, "bus stops");

       layers.busStops.addTo(map);

        stops.forEach(stop => {

            L.circleMarker(
                [stop.lat, stop.lon],
                {
                    radius: 3,
                    color: "#0057b8",
                    fillColor: "#0099ff",
                    fillOpacity: 0.9,
                    weight: 1
                }
            )
            .bindPopup(`
                <b>🚌 ${stop.name}</b><br>
                ${stop.mode}
            `)
            .addTo(layers.busStops);

        });

    }

    catch(error){

        console.error("Could not load bus stops", error);

    }

}

loadBusStops();
// =========================
// TRANSPORT - BUS ROUTES
// =========================

async function loadBusRoutes() {

    try {

        const response =
            await fetch("data/netex/generated/routes.json");

        const routes = await response.json();

        console.log(
            "Loaded",
            routes.length,
            "bus route segments"
        );

        layers.busRoutes.addTo(map);

        routes.forEach(route => {

            L.polyline(route.points, {

                color: "#1976d2",

                weight: 2,

                opacity: 0.55

            }).addTo(layers.busRoutes);

        });

    }

    catch(error){

        console.error(
            "Could not load bus routes",
            error
        );

    }

}

loadBusRoutes();
// =========================
// POLICE
// =========================

async function loadPolice() {

    try {

        const response = await fetch("api/police.php");

        const data = await response.json();

        const container = document.getElementById("police-feed");

        container.innerHTML = "";

        data.slice(0,5).forEach(item => {

            container.innerHTML += `

                <div class="police-item"
                     onclick="window.open('${item.url}','_blank')">

                    <div class="police-title">

                        🚓 ${item.title}

                    </div>

                    <div class="police-meta">

                        ${item.municipality}
                        &nbsp;&nbsp;•&nbsp;&nbsp;
                        ${item.date}
                        &nbsp;
                        ${item.time}

                    </div>

                    <div class="police-source">

                        Polisen ↗

                    </div>

                </div>

            `;

        });

        container.innerHTML += `

            <div class="show-more">

                <a href="#">

                    Visa alla händelser →

                </a>

            </div>

        `;

    }

    catch(error){

        document.getElementById("police-feed").innerHTML =
            "Kunde inte läsa polisens RSS-flöde.";

        console.error(error);

    }

}

loadPolice();