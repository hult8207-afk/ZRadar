<?php

header('Content-Type: application/json; charset=utf-8');

$locations = [

    "ostersund" => [
        "name" => "Östersund",
        "lat" => 63.1792,
        "lon" => 14.6361
    ],

    "are" => [
        "name" => "Åre",
        "lat" => 63.3986,
        "lon" => 13.0800
    ],

    "krokom" => [
        "name" => "Krokom",
        "lat" => 63.3258,
        "lon" => 14.4481
    ],

    "stromsund" => [
        "name" => "Strömsund",
        "lat" => 63.8520,
        "lon" => 15.5566
    ],

    "sveg" => [
        "name" => "Sveg",
        "lat" => 62.0347,
        "lon" => 14.4186
    ],

    "hammarstrand" => [
        "name" => "Hammarstrand",
        "lat" => 63.1105,
        "lon" => 16.3577
    ]

];

$locationId = $_GET["location"] ?? "ostersund";

if(!isset($locations[$locationId])){

    $locationId="ostersund";

}

$location=$locations[$locationId];

$url =
"https://opendata-download-metfcst.smhi.se/api/category/snow1g/version/1/geotype/point/lon/" .
$location["lon"] .
"/lat/" .
$location["lat"] .
"/data.json";

$json=file_get_contents($url);

$data=json_decode($json,true);

$current=$data["timeSeries"][0]["data"];

$icons=[

1=>"☀️",
2=>"🌤",
3=>"⛅",
4=>"☁️",
5=>"☁️",
6=>"☁️",
7=>"🌫",

8=>"🌦",
9=>"🌦",

10=>"🌧",
11=>"🌧",

12=>"🌨",
13=>"🌨",
14=>"🌨",
15=>"🌨",

16=>"🌦",
17=>"🌦",

18=>"🌧",

19=>"⛈",

20=>"⛈",

21=>"❄️",

22=>"🌨",

23=>"🌨",

24=>"🌨",

25=>"🌨",

26=>"🌨",

27=>"🌨"

];

echo json_encode([

    "location"=>$location["name"],

    "temperature"=>round($current["air_temperature"]),

    "wind"=>round($current["wind_speed"],1),

    "humidity"=>$current["relative_humidity"],

    "icon"=>$icons[$current["symbol_code"]] ?? "❔",

    "symbol"=>$current["symbol_code"]

],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);