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

    restAreas: L.layerGroup(),

    cameras: L.layerGroup(),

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

    

        stops.forEach(stop => {

      L.marker(
    [stop.lat, stop.lon],
    {
        icon: L.divIcon({
            className: "bus-stop-icon",
            html: `
                <div style="
                    width:22px;
                    height:22px;
                    background:#0057b8;
                    border:2px solid white;
                    border-radius:50%;
                    display:flex;
                    align-items:center;
                    justify-content:center;
                    font-size:13px;
                    box-shadow:0 1px 4px rgba(0,0,0,.35);
                ">
                    🚌
                </div>
            `,
            iconSize: [22,22],
            iconAnchor: [11,11]
        })
    }
)
        .bindPopup(`
    <b>🚌 ${stop.name}</b>
    <hr>
    <b>Typ:</b> ${stop.mode}<br>
    <i>Avgångstider kommer i en senare version.</i>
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

        const routesResponse =
            await fetch("data/netex/generated/routes.json");

        const routeSegments = await routesResponse.json();

        const geometryLookup = {};

        routeSegments.forEach(segment => {

            geometryLookup[segment.id] = segment.points;

        });

        const busLinesResponse =
            await fetch("data/netex/generated/buslines.json");

        const busLines = await busLinesResponse.json();

        console.log(
            "Loaded",
            routeSegments.length,
            "ServiceLink geometries"
        );

        console.log(
            "Loaded",
            busLines.length,
            "bus lines"
        );

        

       const routeColours = [
    "#e53935", // Röd
    "#1e88e5", // Blå
    "#43a047", // Grön
    "#fb8c00", // Orange
    "#8e24aa", // Lila
    "#00acc1", // Turkos
    "#6d4c41", // Brun
    "#3949ab", // Indigo
    "#d81b60", // Rosa
    "#7cb342"  // Lime
];

        function colourForPublicCode(publicCode) {

            let hash = 0;

            for (let i = 0; i < publicCode.length; i++) {

                hash =
                    ((hash << 5) - hash) +
                    publicCode.charCodeAt(i);

                hash |= 0;

            }

            return routeColours[
                Math.abs(hash) % routeColours.length
            ];

        }

        function appendSegment(points, segment) {

            if (!segment || segment.length === 0) {
                return;
            }

            const nextSegment = segment.slice();

            if (
                points.length > 0 &&
                nextSegment.length > 0 &&
                points[points.length - 1][0] === nextSegment[0][0] &&
                points[points.length - 1][1] === nextSegment[0][1]
            ) {

                nextSegment.shift();

            }

            points.push(...nextSegment);

        }

        busLines.forEach(busLine => {

            const colour =
                colourForPublicCode(busLine.publicCode || busLine.id);

            busLine.routes.forEach(route => {

                const points = [];

                route.serviceLinks.forEach(serviceLinkId => {

                    appendSegment(
                        points,
                        geometryLookup[serviceLinkId]
                    );

                });

                if (points.length < 2) {
                    return;
                }

                L.polyline(points, {
                    color: colour,
                    weight: 3,
                    opacity: 0.65
                })
                .bindPopup(`
                    <b>Busslinje ${busLine.publicCode}</b><br>
                    ${busLine.name}<br>
                    <small>${route.routeId}</small>
                `)
                .addTo(layers.busRoutes);

            });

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
// TRAFIKVERKET - REST AREAS
// =========================

async function loadRestAreas() {

    try {

        const response =
            await fetch("data/trafikverket/restareas.json");

        const restAreas =
            await response.json();

        console.log(
            "Loaded",
            restAreas.length,
            "rest areas"
        );

        

        restAreas.forEach(area => {

            L.circleMarker(

                [area.lat, area.lon],

                {

                    radius: 6,

                    color: "#2e7d32",

                    fillColor: "#66bb6a",

                    fillOpacity: 0.9,

                    weight: 1

                }

            )

            .bindPopup(`

<b>🚻 ${area.name}</b><br>

🚗 Personbilar: ${area.cars}<br>

🚛 Lastbilar: ${area.trucks}<br>

🚽 Toaletter: ${area.toilets}<br>

♿ HCP-toaletter: ${area.accessible_toilets}<br>

🛝 Lekplats: ${area.playground ? "Ja" : "Nej"}<br>

🚌 Bussparkering: ${area.bus_parking ? "Ja" : "Nej"}<br>

🚐 Latrintömning: ${area.camper_dump ? "Ja" : "Nej"}

`)

            .addTo(layers.restAreas);

        });

    }

    catch(error){

        console.error(

            "Could not load rest areas",

            error

        );

    }

}

loadRestAreas();

// =========================
// TRAFIKVERKET - CAMERAS
// =========================

async function loadCameras() {

    try {

        const response =
            await fetch("data/trafikverket/cameras.json");

        const cameras =
            await response.json();

        console.log(
            "Loaded",
            cameras.length,
            "cameras"
        );

        

        cameras.forEach(camera => {

            L.circleMarker(

                [camera.lat, camera.lon],

                {

                    radius: 5,

                    color: "#222",

                    fillColor: "#ffffff",

                    fillOpacity: 1,

                    weight: 2

                }

            )

            .bindPopup(`

<b>📷 ${camera.name}</b><br><br>

<img
src="${camera.thumbnail}"
style="width:300px;border-radius:6px;"><br><br>

<b>Beskrivning:</b><br>
${camera.description}<br><br>

<b>Senast uppdaterad:</b><br>
${camera.photoTime}<br><br>

<a href="${camera.fullsize}" target="_blank">
Visa fullstor bild
</a>

`)

            .addTo(layers.cameras);

        });

    }

    catch(error){

        console.error(
            "Could not load cameras",
            error
        );

    }

}

loadCameras();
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

// Initial visible layers

layers.busStops.addTo(map);
layers.busRoutes.addTo(map);
layers.restAreas.addTo(map);
layers.cameras.addTo(map);

const layerButton = document.getElementById("layer-toggle");
const layerPanel = document.getElementById("layer-panel");

console.log(layerButton);
console.log(layerPanel);

layerButton.onclick = function () {


    layerPanel.classList.toggle("open");

};
