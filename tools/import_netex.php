<?php

error_reporting(E_ALL);
ini_set('display_errors',1);

$input = __DIR__ . "/../data/netex/extracted/_stops.xml";
$output = __DIR__ . "/../data/netex/generated/stops.json";

$xml = simplexml_load_file($input);

$ns = $xml->getDocNamespaces(true);
$xml->registerXPathNamespace("n",$ns[""]);

$stops = [];

foreach($xml->xpath("//n:StopPlace") as $stop){

    $stops[] = [

        "id" => (string)$stop["id"],

        "name" => (string)$stop->Name,

        "shortName" => (string)$stop->ShortName,

        "lat" => (float)$stop->Centroid->Location->Latitude,

        "lon" => (float)$stop->Centroid->Location->Longitude,

        "mode" => (string)$stop->TransportMode,

        "municipality" => (string)$stop->TopographicPlaceRef["ref"]

    ];

}

usort($stops,function($a,$b){
    return strcmp($a["name"],$b["name"]);
});

if(!is_dir(dirname($output))){
    mkdir(dirname($output),0777,true);
}

file_put_contents(
    $output,
    json_encode(
        $stops,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    )
);

echo "<h1>Import Complete</h1>";

echo "<p><strong>".count($stops)."</strong> stops imported.</p>";

echo "<p><a href='../data/netex/generated/stops.json'>Open stops.json</a></p>";