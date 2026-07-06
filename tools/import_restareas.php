<?php

echo "Opening restareas_raw.json...\n";

$input = __DIR__ . '/../data/trafikverket/restareas_raw.json';
$output = __DIR__ . '/../data/trafikverket/restareas.json';

$json = json_decode(file_get_contents($input), true);

if (!$json) {
    die("Could not read JSON.\n");
}

$restareas = [];

$data = $json['RESPONSE']['RESULT'][0]['Rastplatser'] ?? [];

echo "Found " . count($data) . " rest areas.\n";

foreach ($data as $area) {

    $wkt = $area['Geometry']['WKT-WGS84-3D']
        ?? $area['Geometric_Position']['WKT-WGS84-3D']
        ?? '';

    if (!$wkt) {
        continue;
    }

    if (!preg_match('/POINT(?: Z)?\s*\(([-0-9\.]+)\s+([-0-9\.]+)/', $wkt, $m)) {
        continue;
    }

    $lon = (float)$m[1];
    $lat = (float)$m[2];

    $restareas[] = [

        'name' => $area['Rastplatsnamn'] ?? '',

        'lat' => $lat,
        'lon' => $lon,

        'cars' =>
            $area['Totalt_antal_parkeringsplatser_för_personbil'] ?? 0,

        'trucks' =>
            $area['Totalt_antal_parkeringsplatser_för_lastbil_släp'] ?? 0,

        'toilets' =>
            $area['Totalt_antal_toaletter'] ?? 0,

        'accessible_toilets' =>
            $area['Antal_HCP_anpassade_toalett'] ?? 0,

        'playground' =>
            ($area['Lekutrustning'] ?? '') === 'Ja',

        'camper_dump' =>
            ($area['Latrintömning'] ?? '') === 'Ja',

        'bus_parking' =>
            ($area['Finns_skyltad_markerad_plats_för_buss'] ?? '') === 'Ja'

    ];

}

file_put_contents(
    $output,
    json_encode($restareas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
);

echo "\n";
echo "=====================================\n";
echo "Import complete\n";
echo "Rest areas: " . count($restareas) . "\n";
echo "Saved to:\n";
echo $output . "\n";
echo "=====================================\n";