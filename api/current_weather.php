<?php

header('Content-Type: application/json; charset=utf-8');

require_once "weather_icons.php";

$locations = [

    "ostersund"=>[
        "name"=>"Östersund",
        "lat"=>63.1792,
        "lon"=>14.6361
    ],

    "are"=>[
        "name"=>"Åre",
        "lat"=>63.3986,
        "lon"=>13.0800
    ],

    "krokom"=>[
        "name"=>"Krokom",
        "lat"=>63.3258,
        "lon"=>14.4481
    ],

    "stromsund"=>[
        "name"=>"Strömsund",
        "lat"=>63.8520,
        "lon"=>15.5566
    ],

    "sveg"=>[
        "name"=>"Sveg",
        "lat"=>62.0347,
        "lon"=>14.4186
    ],

    "hammarstrand"=>[
        "name"=>"Hammarstrand",
        "lat"=>63.1105,
        "lon"=>16.3577
    ]

];

$locationId=$_GET["location"] ?? "ostersund";

if(!isset($locations[$locationId])){

    $locationId="ostersund";

}

$location=$locations[$locationId];

$url=

"https://opendata-download-metfcst.smhi.se/api/category/snow1g/version/1/geotype/point/lon/"

.$location["lon"].

"/lat/"

.$location["lat"].

"/data.json";

$json=@file_get_contents($url);

if(!$json){

    http_response_code(500);

    echo json_encode([

        "status"=>"error",

        "message"=>"Could not contact SMHI."

    ]);

    exit;

}

$data=json_decode($json,true);

$current=$data["timeSeries"][0];

$currentData=$current["data"];

$currentIcon=getWeatherIcon($currentData["symbol_code"]);

$response=[

    "location"=>$location["name"],

    "updated"=>substr($data["referenceTime"],11,5),

    "current"=>[

        "temperature"=>round($currentData["air_temperature"]),

        "wind"=>round($currentData["wind_speed"],1),

        "humidity"=>$currentData["relative_humidity"],

        "precipitation_probability"=>$currentData["probability_of_precipitation"],

        "emoji"=>$currentIcon["emoji"],

        "icon"=>$currentIcon["name"]

    ],

    "forecast"=>[]

];

for($i=1;$i<=6;$i++){

    if(!isset($data["timeSeries"][$i])){

        break;

    }

    $hour=$data["timeSeries"][$i];

    $hourData=$hour["data"];

    $icon=getWeatherIcon($hourData["symbol_code"]);

    $response["forecast"][]=[

        "time"=>substr($hour["time"],11,5),

        "temperature"=>round($hourData["air_temperature"]),

        "emoji"=>$icon["emoji"],

        "icon"=>$icon["name"]

    ];

}

echo json_encode(

    $response,

    JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE

);