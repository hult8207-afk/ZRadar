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

let busStopsLoaded = false;
let busStopData = [];
let busStopMarkers = {};

const busStopMinZoom = 12;
const stopDepartureCache = {};

const contextPanelTitle =
    document.getElementById("context-title");

const contextPanelContent =
    document.getElementById("context-content");

let jobTechData = null;
let jobTechLoadPromise = null;
const jobFilterState = {
    query: "",
    municipality: "",
    deadlineSoon: false
};

function escapeHtml(value) {

    return String(value)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");

}

function formatDate(value) {

    if (!value) {
        return "";
    }

    const date =
        new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return date.toLocaleDateString("sv-SE", {
        year: "numeric",
        month: "short",
        day: "numeric"
    });

}

function departureFilenameForStop(stopId) {

    return "stop_" +
        String(stopId).replace(/[^A-Za-z0-9_-]/g, "_") +
        ".json";

}

function setContextPanel(context) {

    if (!contextPanelTitle || !contextPanelContent) {
        return;
    }

    contextPanelTitle.textContent =
        context.title || "Just nu";

    contextPanelContent.innerHTML =
        context.html || `
            <p class="context-empty">
                Välj något på kartan
            </p>
        `;

}

const headerStatusWidgets = [
    {
        icon: "🏠",
        value: "152",
        tooltip: "Bostäder och lokala lägen",
        title: "Bostäder",
        content: "Demo: 152 lokala objekt kan visas här när källan är ansluten."
    },
    {
        icon: "💼",
        value: "–",
        tooltip: "Lediga jobb i Jämtland",
        title: "Lediga jobb",
        type: "jobs",
        content: "Laddar lediga jobb..."
    },
    {
        icon: "🚓",
        value: "3",
        tooltip: "Aktuella polishändelser",
        title: "Polis",
        content: "Demo: 3 aktuella händelser. Kartkoppling kommer i en senare byggfas."
    },
    {
        icon: "🚌",
        value: "2",
        tooltip: "Kollektivtrafik och störningar",
        title: "Kollektivtrafik",
        content: "Demo: 2 trafiklägen. Avgångar visas redan via hållplatser på kartan."
    },
    {
        icon: "⚠️",
        value: "0",
        tooltip: "Varningar och viktiga meddelanden",
        title: "Varningar",
        content: "Demo: Inga aktiva varningar just nu."
    }
];

function statusWidgetHtml(widget) {

    return `
        <button
            class="status-widget"
            type="button"
            title="${escapeHtml(widget.tooltip)}"
            aria-label="${escapeHtml(widget.tooltip)}">
            <span class="status-widget-icon" aria-hidden="true">
                ${escapeHtml(widget.icon)}
            </span>
            <span class="status-widget-value">
                ${escapeHtml(widget.value)}
            </span>
        </button>
    `;

}

function renderHeaderStatusWidgets() {

    const container =
        document.getElementById("status-widgets");

    if (!container) {
        return;
    }

    container.innerHTML =
        headerStatusWidgets.map(statusWidgetHtml).join("");

    Array.from(container.querySelectorAll(".status-widget"))
        .forEach((button, index) => {

            const widget =
                headerStatusWidgets[index];

            button.addEventListener("click", () => {

                if (widget.type === "jobs") {

                    showJobsContext();

                    return;

                }

                setContextPanel({
                    title: widget.title,
                    html: `
                        <div class="context-kicker">Status</div>
                        <div class="context-heading">
                            ${escapeHtml(widget.title)}
                        </div>
                        <p class="context-muted">
                            ${escapeHtml(widget.content)}
                        </p>
                    `
                });

            });

        });

}

renderHeaderStatusWidgets();

async function loadJobTechData() {

    if (jobTechData) {
        return jobTechData;
    }

    if (!jobTechLoadPromise) {

        jobTechLoadPromise =
            fetch("data/jobtech/generated/jobs_23.json")
                .then(response => {

                    if (!response.ok) {
                        throw new Error("Could not load JobTech data.");
                    }

                    return response.json();

                })
                .then(data => {

                    jobTechData = data;

                    const jobsWidget =
                        headerStatusWidgets.find(widget =>
                            widget.type === "jobs"
                        );

                    if (jobsWidget) {

                        const jobs =
                            Array.isArray(data.jobs)
                                ? data.jobs
                                : [];

                        jobsWidget.value =
                            String(data.total || jobs.length);

                        jobsWidget.content =
                            `${jobsWidget.value} lediga jobb i Jämtland.`;

                        renderHeaderStatusWidgets();

                    }

                    return data;

                })
                .catch(error => {

                    console.error("Could not load JobTech data", error);
                    jobTechLoadPromise = null;

                    throw error;

                });

    }

    return jobTechLoadPromise;

}

function normalizeSearchValue(value) {

    return String(value || "").toLocaleLowerCase("sv-SE");

}

function isJobDeadlineSoon(job) {

    if (!job.deadline) {
        return false;
    }

    const deadline =
        new Date(job.deadline);

    if (Number.isNaN(deadline.getTime())) {
        return false;
    }

    const now =
        new Date();

    const soon =
        new Date(now);

    soon.setDate(soon.getDate() + 14);

    return deadline >= now && deadline <= soon;

}

function jobMatchesFilters(job) {

    if (
        jobFilterState.municipality &&
        job.municipality !== jobFilterState.municipality
    ) {
        return false;
    }

    if (jobFilterState.deadlineSoon && !isJobDeadlineSoon(job)) {
        return false;
    }

    if (!jobFilterState.query) {
        return true;
    }

    const haystack =
        [
            job.title,
            job.employer,
            job.municipality,
            job.occupation
        ]
        .map(normalizeSearchValue)
        .join(" ");

    return haystack.includes(
        normalizeSearchValue(jobFilterState.query)
    );

}

function filteredJobs(jobs) {

    return jobs.filter(jobMatchesFilters);

}

function municipalityOptions(jobs) {

    const preferredMunicipalities = [
        "Östersund",
        "Krokom",
        "Åre",
        "Strömsund",
        "Berg",
        "Bräcke",
        "Härjedalen",
        "Ragunda"
    ];

    const present =
        new Set(
            jobs
                .map(job => job.municipality)
                .filter(Boolean)
        );

    return preferredMunicipalities.filter(municipality =>
        present.has(municipality)
    );

}

function jobItemHtml(job) {

    const deadline =
        formatDate(job.deadline);

    return `
        <article class="job-item">
            <h3>${escapeHtml(job.title || "Ledigt jobb")}</h3>
            <div class="job-meta">
                ${escapeHtml(job.employer || "Okänd arbetsgivare")}
            </div>
            <div class="job-meta">
                ${escapeHtml(job.municipality || "Jämtland")}
            </div>
            ${
                deadline
                    ? `<div class="job-deadline">
                        Sista ansökningsdag ${escapeHtml(deadline)}
                    </div>`
                    : ""
            }
            ${
                job.url
                    ? `<a class="job-link"
                          href="${escapeHtml(job.url)}"
                          target="_blank"
                          rel="noopener noreferrer">
                        Visa annons
                    </a>`
                    : ""
            }
        </article>
    `;

}

function renderJobResults(data) {

    const jobs =
        data && Array.isArray(data.jobs)
            ? data.jobs
            : [];

    const results =
        filteredJobs(jobs);

    const count =
        document.getElementById("job-result-count");

    const list =
        document.getElementById("job-results");

    if (count) {

        count.textContent =
            `${results.length} jobb`;

    }

    if (!list) {
        return;
    }

    if (results.length === 0) {

        list.innerHTML = `
            <p class="context-muted">
                Inga jobb matchar filtret.
            </p>
        `;

        return;

    }

    list.innerHTML =
        results.map(jobItemHtml).join("");

}

function bindJobFilters(data) {

    const searchInput =
        document.getElementById("job-search");

    const municipalitySelect =
        document.getElementById("job-municipality");

    const deadlineSoonCheckbox =
        document.getElementById("job-deadline-soon");

    if (searchInput) {

        searchInput.addEventListener("input", event => {

            jobFilterState.query =
                event.target.value.trim();

            renderJobResults(data);

        });

    }

    if (municipalitySelect) {

        municipalitySelect.addEventListener("change", event => {

            jobFilterState.municipality =
                event.target.value;

            renderJobResults(data);

        });

    }

    if (deadlineSoonCheckbox) {

        deadlineSoonCheckbox.addEventListener("change", event => {

            jobFilterState.deadlineSoon =
                event.target.checked;

            renderJobResults(data);

        });

    }

}

function jobContextHtml(data) {

    const jobs =
        data && Array.isArray(data.jobs)
            ? data.jobs
            : [];

    if (jobs.length === 0) {

        return `
            <div class="context-kicker">Jobb</div>
            <div class="context-heading">Lediga jobb</div>
            <p class="context-muted">
                Inga lediga jobb kunde visas just nu.
            </p>
        `;

    }

    const municipalities =
        municipalityOptions(jobs);

    const initialResults =
        filteredJobs(jobs);

    return `
        <div class="context-kicker">Jobb</div>
        <div class="context-heading">Lediga jobb</div>
        <div class="job-filters">
            <input
                id="job-search"
                class="job-search"
                type="search"
                placeholder="Sök jobb"
                value="${escapeHtml(jobFilterState.query)}">
            <select id="job-municipality" class="job-select">
                <option value="">Alla kommuner</option>
                ${municipalities.map(municipality => `
                    <option
                        value="${escapeHtml(municipality)}"
                        ${
                            municipality === jobFilterState.municipality
                                ? "selected"
                                : ""
                        }>
                        ${escapeHtml(municipality)}
                    </option>
                `).join("")}
            </select>
            <label class="job-checkbox">
                <input
                    id="job-deadline-soon"
                    type="checkbox"
                    ${jobFilterState.deadlineSoon ? "checked" : ""}>
                <span>Sista ansökningsdag snart</span>
            </label>
        </div>
        <div class="job-result-count" id="job-result-count">
            ${initialResults.length} jobb
        </div>
        <div class="job-list" id="job-results">
            ${
                initialResults.length > 0
                    ? initialResults.map(jobItemHtml).join("")
                    : `<p class="context-muted">
                        Inga jobb matchar filtret.
                    </p>`
            }
        </div>
    `;

}

async function showJobsContext() {

    setContextPanel({
        title: "Lediga jobb",
        html: `
            <div class="context-kicker">Jobb</div>
            <div class="context-heading">Lediga jobb</div>
            <p class="context-muted">
                Laddar lediga jobb...
            </p>
        `
    });

    try {

        const data =
            await loadJobTechData();

        setContextPanel({
            title: "Lediga jobb",
            html: jobContextHtml(data)
        });

        bindJobFilters(data);

    } catch (error) {

        setContextPanel({
            title: "Lediga jobb",
            html: `
                <div class="context-kicker">Jobb</div>
                <div class="context-heading">Lediga jobb</div>
                <p class="context-muted">
                    Kunde inte läsa lediga jobb just nu.
                </p>
            `
        });

    }

}

loadJobTechData();

function toggleLayer(name){

    if(map.hasLayer(layers[name])){

        map.removeLayer(layers[name]);

        if(name === "busStops"){

            clearVisibleBusStops();

        }

    }else{

        map.addLayer(layers[name]);

        if(name === "busStops"){

            loadBusStops();

        }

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

const busRouteRenderer = L.canvas({
    padding: 0.5
});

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

async function loadBusStopsLegacy() {

    try {

        if (busStopsLoaded) {
            return;
        }

        busStopsLoaded = true;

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

        busStopsLoaded = false;

        console.error("Could not load bus stops", error);

    }

}

function clearVisibleBusStops() {

    Object.values(busStopMarkers).forEach(marker => {

        layers.busStops.removeLayer(marker);

    });

    busStopMarkers = {};

}

function renderVisibleBusStops() {

    if (!map.hasLayer(layers.busStops)) {
        return;
    }

    if (map.getZoom() < busStopMinZoom) {

        clearVisibleBusStops();

        return;

    }

    const bounds =
        map.getBounds().pad(0.1);

    const visibleStopIds = {};

    busStopData.forEach(stop => {

        if (!bounds.contains([stop.lat, stop.lon])) {
            return;
        }

        visibleStopIds[stop.id] = true;

        if (busStopMarkers[stop.id]) {
            return;
        }

        const marker = L.circleMarker(
            [stop.lat, stop.lon],
            {
                radius: 3,
                color: "#0057b8",
                weight: 1,
                opacity: 0.55,
                fillColor: "#0057b8",
                fillOpacity: 0.35
            }
        )
        .bindPopup(
            busStopPopupHtml(stop),
            {
                autoPan: false
            }
        );

        marker.on("click", () => {

            showBusStopContext(stop);

        });

        busStopMarkers[stop.id] = marker;
        layers.busStops.addLayer(marker);

    });

    Object.keys(busStopMarkers).forEach(stopId => {

        if (visibleStopIds[stopId]) {
            return;
        }

        layers.busStops.removeLayer(busStopMarkers[stopId]);
        delete busStopMarkers[stopId];

    });

}

function busStopPopupHtml(stop) {

    return `
        <b>Hållplats</b><br>
        ${escapeHtml(stop.name)}<br>
        <i>Information visas i sidopanelen</i>
    `;

}

function busStopContextHtml(stop, departureData) {

    const groups =
        departureData && Array.isArray(departureData.groups)
            ? departureData.groups
            : [];

    let html = `
        <div class="context-kicker">Hållplats</div>
        <div class="context-heading">
            ${escapeHtml(stop.name)}
        </div>
    `;

    if (groups.length === 0) {

        return html + `
            <p class="context-muted">
                Avgångar kommer senare
            </p>
        `;

    }

    return html + groups.map(group => {

        const headsign =
            group.headsign
                ? `Mot ${escapeHtml(group.headsign)}`
                : "";

        return `
            <div class="departure-group">
                <div class="departure-line">
                    Linje ${escapeHtml(group.publicCode)}
                </div>
                <div class="departure-name">
                    ${escapeHtml(group.displayName || "")}
                </div>
                <div class="departure-headsign">
                    ${headsign}
                </div>
                <div class="departure-times">
                    ${group.departures.map(escapeHtml).join("<br>")}
                </div>
            </div>
        `;

    }).join("");

}

async function fetchStopDepartures(stop) {

    if (stopDepartureCache[stop.id]) {
        return stopDepartureCache[stop.id];
    }

    try {

        const filename =
            departureFilenameForStop(stop.id);

        const response =
            await fetch(
                "data/netex/generated/departures/" + filename
            );

        if (!response.ok) {
            return null;
        }

        const departureData =
            await response.json();

        stopDepartureCache[stop.id] = departureData;

        return departureData;

    } catch (error) {

        console.error(
            "Could not load stop departures",
            error
        );

        return null;

    }

}

async function showBusStopContext(stop) {

    setContextPanel({
        title: "Hållplats",
        html: `
            <div class="context-kicker">Hållplats</div>
            <div class="context-heading">
                ${escapeHtml(stop.name)}
            </div>
            <p class="context-muted">
                Laddar avgångar...
            </p>
        `
    });

    const departureData =
        await fetchStopDepartures(stop);

    setContextPanel({
        title: "Hållplats",
        html: busStopContextHtml(stop, departureData)
    });

}

async function loadBusStops() {

    try {

        if (!busStopsLoaded) {

            busStopsLoaded = true;

            const response =
                await fetch("data/netex/generated/stops.json");

            busStopData =
                await response.json();

            console.log(
                "Loaded",
                busStopData.length,
                "bus stops"
            );

        }

        renderVisibleBusStops();

    }

    catch(error){

        busStopsLoaded = false;

        console.error("Could not load bus stops", error);

    }

}

map.on("zoomend moveend", renderVisibleBusStops);

// =========================
// TRANSPORT - BUS ROUTES
// =========================

async function loadBusRoutesLegacy() {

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

        const busRoutePolylines = [];
        const busRouteGroups = {};
        let selectedPublicCode = null;
        let busRoutesAreFaded = false;

        const normalBusRouteStyle = {
            weight: 3,
            opacity: 0.28
        };

        const fadedBusRouteStyle = {
            weight: 2,
            opacity: 0.08
        };

        const selectedBusRouteStyle = {
            weight: 6,
            opacity: 0.95
        };

        function styleBusRoutes(items, style, bringToFront) {

            items.forEach(item => {

                item.polyline.setStyle(style);

                if (bringToFront) {

                    item.polyline.bringToFront();

                }

            });

        }

        function resetBusRouteStyles() {

            if (!busRoutesAreFaded && selectedPublicCode === null) {
                return;
            }

            selectedPublicCode = null;
            busRoutesAreFaded = false;

            styleBusRoutes(
                busRoutePolylines,
                normalBusRouteStyle,
                false
            );

        }

        function selectBusRoute(publicCode) {

            if (!busRoutesAreFaded) {

                busRoutePolylines.forEach(item => {

                    if (item.publicCode !== publicCode) {

                        item.polyline.setStyle(fadedBusRouteStyle);

                    }

                });

                busRoutesAreFaded = true;

            } else if (
                selectedPublicCode !== null &&
                selectedPublicCode !== publicCode &&
                busRouteGroups[selectedPublicCode]
            ) {

                styleBusRoutes(
                    busRouteGroups[selectedPublicCode],
                    fadedBusRouteStyle,
                    false
                );

            }

            selectedPublicCode = publicCode;

            styleBusRoutes(
                busRouteGroups[publicCode] || [],
                selectedBusRouteStyle,
                true
            );

        }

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

            const publicCode =
                busLine.publicCode || busLine.id;

            const colour =
                colourForPublicCode(publicCode);

            const routeVariantCount =
                busLine.routes.length;

            if (!busRouteGroups[publicCode]) {

                busRouteGroups[publicCode] = [];

            }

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

                const routeLine = L.polyline(points, {
                    color: colour,
                    weight: 3,
                    opacity: 0.65,
                    renderer: busRouteRenderer,
                    smoothFactor: 2,
                    bubblingMouseEvents: false
                })
                .bindPopup(`
                    <b>Busslinje ${publicCode}</b><br>
                    ${busLine.name}
                `)
                .addTo(layers.busRoutes);

                const routeItem = {
                    publicCode: publicCode,
                    polyline: routeLine
                };

                busRoutePolylines.push(routeItem);

                busRouteGroups[publicCode].push(routeItem);

                routeLine.on("click", event => {

                    if (event.originalEvent) {

                        L.DomEvent.stopPropagation(event.originalEvent);

                    }

                    selectBusRoute(publicCode);

                });

                routeLine.on("mouseover", () => {

                    map.getContainer().style.cursor = "pointer";

                });

                routeLine.on("mouseout", () => {

                    map.getContainer().style.cursor = "";

                });

            });

        });

        map.on("click", resetBusRouteStyles);

    }

    catch(error){

        console.error(
            "Could not load bus routes",
            error
        );

    }

}

async function loadBusRoutes() {

    try {

        const routeSegmentsResponse =
            await fetch("data/netex/generated/routes.json");

        const routeSegments = await routeSegmentsResponse.json();
        const geometryLookup = {};

        routeSegments.forEach(segment => {

            geometryLookup[segment.id] = segment.points;

        });

        const busLinesResponse =
            await fetch("data/netex/generated/buslines.json");

        const busLines = await busLinesResponse.json();

        const routeColours = [
            "#e53935",
            "#1e88e5",
            "#43a047",
            "#fb8c00",
            "#8e24aa",
            "#00acc1",
            "#6d4c41",
            "#3949ab",
            "#d81b60",
            "#7cb342"
        ];

        const normalBusRouteStyle = {
            weight: 3,
            opacity: 0.28
        };

        const fadedBusRouteStyle = {
            weight: 2,
            opacity: 0.08
        };

        const selectedBusRouteStyle = {
            weight: 6,
            opacity: 0.95
        };

        const busRouteGroups = {};
        let selectedPublicCode = null;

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

        function routePoints(route) {

            if (route.points) {
                return route.points;
            }

            const points = [];

            route.serviceLinks.forEach(serviceLinkId => {

                appendSegment(points, geometryLookup[serviceLinkId]);

            });

            route.points = points;

            return points;

        }

        function routePopupHtml(group) {

            return `
                <b>Busslinje ${group.publicCode}</b><br>
                ${group.name}
            `;

        }

        function showRoutePopup(group, latlng) {

            L.popup()
                .setLatLng(latlng)
                .setContent(routePopupHtml(group))
                .openOn(map);

        }

        function makeRouteLine(group, route, points) {

            const routeLine = L.polyline(points, {
                color: group.colour,
                weight: 3,
                opacity: 0.65,
                renderer: busRouteRenderer,
                smoothFactor: 2,
                bubblingMouseEvents: false
            });

            routeLine.on("click", event => {

                if (event.originalEvent) {

                    L.DomEvent.stopPropagation(event.originalEvent);

                }

                selectedPublicCode = group.publicCode;
                renderBusRoutes();
                showRoutePopup(group, event.latlng);

            });

            routeLine.on("mouseover", () => {

                map.getContainer().style.cursor = "pointer";

            });

            routeLine.on("mouseout", () => {

                map.getContainer().style.cursor = "";

            });

            return routeLine;

        }

        function addLine(polyline) {

            if (!layers.busRoutes.hasLayer(polyline)) {

                layers.busRoutes.addLayer(polyline);

            }

        }

        function removeLine(polyline) {

            if (polyline && layers.busRoutes.hasLayer(polyline)) {

                layers.busRoutes.removeLayer(polyline);

            }

        }

        function setRouteStyle(polyline, style, bringToFront) {

            polyline.setStyle(style);

            if (bringToFront) {

                polyline.bringToFront();

            }

        }

        function ensureOverviewLine(group) {

            if (group.overviewLine) {
                return group.overviewLine;
            }

            group.overviewLine =
                makeRouteLine(
                    group,
                    group.representativeRoute,
                    routePoints(group.representativeRoute)
                );

            group.overviewBounds =
                group.overviewLine.getBounds();

            return group.overviewLine;

        }

        function ensureVariantLine(group, route) {

            if (route.polyline) {
                return route.polyline;
            }

            route.polyline =
                makeRouteLine(
                    group,
                    route,
                    routePoints(route)
                );

            return route.polyline;

        }

        function showOverviewLine(group, style) {

            const overviewLine = ensureOverviewLine(group);

            addLine(overviewLine);
            setRouteStyle(overviewLine, style, false);

            group.routes.forEach(route => {

                removeLine(route.polyline);

            });

        }

        function showVariantLines(group, style, bringToFront) {

            removeLine(group.overviewLine);

            group.routes.forEach(route => {

                const routeLine =
                    ensureVariantLine(group, route);

                addLine(routeLine);
                setRouteStyle(routeLine, style, bringToFront);

            });

        }

        function groupIntersectsViewport(group, viewportBounds) {

            const overviewLine =
                ensureOverviewLine(group);

            if (!group.overviewBounds) {

                group.overviewBounds =
                    overviewLine.getBounds();

            }

            return viewportBounds.intersects(group.overviewBounds);

        }

        function renderBusRoutes() {

            Object.values(busRouteGroups).forEach(group => {

                const selected =
                    group.publicCode === selectedPublicCode;

                const shouldShowVariants =
                    selected;

                const style =
                    selectedPublicCode === null
                        ? normalBusRouteStyle
                        : selected
                            ? selectedBusRouteStyle
                            : fadedBusRouteStyle;

                if (shouldShowVariants) {

                    showVariantLines(group, style, selected);

                } else {

                    showOverviewLine(group, style);

                }

            });

        }

        busLines.forEach(busLine => {

            const publicCode =
                busLine.publicCode || busLine.id;

            const representativeRoute =
                busLine.routes.reduce((bestRoute, route) => {

                    if (
                        !bestRoute ||
                        route.serviceLinks.length >
                        bestRoute.serviceLinks.length
                    ) {

                        return route;

                    }

                    return bestRoute;

                }, null);

            if (!representativeRoute) {
                return;
            }

            busRouteGroups[publicCode] = {
                publicCode: publicCode,
                name: busLine.name,
                colour: colourForPublicCode(publicCode),
                routes: busLine.routes,
                representativeRoute: representativeRoute,
                overviewLine: null,
                overviewBounds: null
            };

        });

        console.log(
            "Loaded",
            Object.keys(busRouteGroups).length,
            "bus lines"
        );

        renderBusRoutes();

        map.on("click", () => {

            if (selectedPublicCode === null) {
                return;
            }

            selectedPublicCode = null;
            renderBusRoutes();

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
