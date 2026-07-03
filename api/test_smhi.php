<?php

header('Content-Type: application/json; charset=utf-8');

$url = "https://opendata-download-metfcst.smhi.se/api/category/snow1g/version/1/geotype/point/lon/16.158/lat/58.5812/data.json";

$json = file_get_contents($url);

echo $json;