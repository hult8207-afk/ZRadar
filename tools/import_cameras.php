<?php

echo "Opening cameras_raw.json...\n";

$input = __DIR__ . '/../data/trafikverket/cameras_raw.json';
$output = __DIR__ . '/../data/trafikverket/cameras.json';

$json = json_decode(file_get_contents($input), true);

if (!$json) {
    die("Could not read JSON.\n");
}

$cameras = [];

$data = $json['RESPONSE']['RESULT'][0]['Camera'] ?? [];

echo "Found " . count($data) . " cameras.\n";

foreach ($data as $camera) {

    if (!isset($camera['Geometry']['WGS84'])) {
        continue;
    }

    if (!preg_match('/POINT\s*\(([-0-9\.]+)\s+([-0-9\.]+)\)/',
        $camera['Geometry']['WGS84'],
        $m))
    {
        continue;
    }

    $lon = (float)$m[1];
    $lat = (float)$m[2];

    $cameras[] = [

        'id' => $camera['Id'] ?? '',

        'name' => $camera['Name'] ?? '',

        'description' => $camera['Description'] ?? '',

        'lat' => $lat,

        'lon' => $lon,

        'direction' => $camera['Direction'] ?? 0,

        'type' => $camera['Type'] ?? '',

        'active' => $camera['Active'] ?? false,

        'thumbnail' => $camera['PhotoUrlThumbnail'] ?? '',

        'image' => $camera['PhotoUrl'] ?? '',

        'fullsize' => $camera['PhotoUrlFullsize'] ?? '',

        'photoTime' => $camera['PhotoTime'] ?? '',

        'county' => $camera['CountyNo'][0] ?? 0

    ];

}

file_put_contents(
    $output,
    json_encode(
        $cameras,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    )
);

echo "\n=====================================\n";
echo "Import complete\n";
echo "Cameras: " . count($cameras) . "\n";
echo "Saved to:\n";
echo $output . "\n";
echo "=====================================\n";