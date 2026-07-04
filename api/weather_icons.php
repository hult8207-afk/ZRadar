<?php

function getWeatherIcon($symbol)
{
    $icons = [

        1 => ["emoji"=>"☀️","name"=>"clear"],

        2 => ["emoji"=>"🌤","name"=>"mostly_clear"],

        3 => ["emoji"=>"⛅","name"=>"partly_cloudy"],

        4 => ["emoji"=>"☁️","name"=>"cloudy"],

        5 => ["emoji"=>"☁️","name"=>"cloudy"],

        6 => ["emoji"=>"☁️","name"=>"overcast"],

        7 => ["emoji"=>"🌫","name"=>"fog"],

        8 => ["emoji"=>"🌦","name"=>"light_rain"],

        9 => ["emoji"=>"🌦","name"=>"rain_showers"],

        10 => ["emoji"=>"🌧","name"=>"rain"],

        11 => ["emoji"=>"🌧","name"=>"heavy_rain"],

        12 => ["emoji"=>"🌨","name"=>"sleet"],

        13 => ["emoji"=>"🌨","name"=>"snow_showers"],

        14 => ["emoji"=>"🌨","name"=>"snow"],

        15 => ["emoji"=>"🌨","name"=>"heavy_snow"],

        16 => ["emoji"=>"🌦","name"=>"mixed_showers"],

        17 => ["emoji"=>"🌦","name"=>"mixed_precipitation"],

        18 => ["emoji"=>"🌧","name"=>"rain_showers"],

        19 => ["emoji"=>"⛈","name"=>"thunderstorm"],

        20 => ["emoji"=>"⛈","name"=>"thunderstorm_rain"],

        21 => ["emoji"=>"❄️","name"=>"thunder_snow"],

        22 => ["emoji"=>"🌨","name"=>"snow"],

        23 => ["emoji"=>"🌨","name"=>"snow"],

        24 => ["emoji"=>"🌨","name"=>"snow"],

        25 => ["emoji"=>"🌨","name"=>"snow"],

        26 => ["emoji"=>"🌨","name"=>"snow"],

        27 => ["emoji"=>"🌨","name"=>"snow"]

    ];

    if(isset($icons[$symbol]))
    {
        return $icons[$symbol];
    }

    return [

        "emoji"=>"❔",

        "name"=>"unknown"

    ];
}