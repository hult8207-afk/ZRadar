// ---------------------
// CLOCK
// ---------------------

function updateClock(){

const now=new Date();

document.getElementById("clock").textContent=
now.toLocaleTimeString("sv-SE",{

hour:"2-digit",
minute:"2-digit"

});

}

updateClock();

setInterval(updateClock,1000);


// ---------------------
// MAP
// ---------------------

const map=L.map('map').setView([63.1767,14.6361],8);

L.tileLayer(

'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',

{

attribution:'© OpenStreetMap contributors'

}

).addTo(map);

L.marker([63.1767,14.6361])

.addTo(map)

.bindPopup("<b>Östersund</b><br>ZRadar starts here.")

.openPopup();


// ---------------------
// POLICE FEED
// ---------------------

async function loadPolice(){

const response=await fetch("api/police.php");

const data=await response.json();

const container=document.getElementById("police-feed");

container.innerHTML="";

data.slice(0,8).forEach(item=>{

container.innerHTML+=`

<div class="police-item"
onclick="window.open('${item.url}','_blank')">

<div class="police-title">

🚓 ${item.title}

</div>

<div class="police-location">

📍 ${item.municipality}

</div>

<div class="police-time">

📅 ${item.date}

&nbsp;&nbsp;

🕒 ${item.time}

</div>

<div style="font-size:12px;color:#005293;margin-top:6px;">

Källa: Polisen ↗

</div>

</div>

`;

});

}

loadPolice();