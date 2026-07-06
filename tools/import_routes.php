<?php

header("Content-Type: text/plain");

$input = __DIR__ . "/../data/netex/extracted/_shared_data.xml";
$output = __DIR__ . "/../data/netex/generated/routes.json";

if (!file_exists($input)) {
    die("ERROR: _shared_data.xml not found\n");
}

echo "=====================================\n";
echo "ZRadar Route Geometry Importer\n";
echo "=====================================\n\n";

echo "Opening _shared_data.xml...\n";

$reader = new XMLReader();

if (!$reader->open($input)) {
    die("Unable to open XML file\n");
}

$routes = [];

$totalServiceLinks = 0;
$busLinks = 0;
$geometryLinks = 0;

function parsePosList(string $text): array
{
    $values = preg_split('/\s+/', trim($text));

    $points = [];

    for ($i = 0; $i < count($values) - 1; $i += 2) {

        $points[] = [
            (float)$values[$i],
            (float)$values[$i + 1]
        ];
    }

    return $points;
}

while ($reader->read()) {

    if (
        $reader->nodeType !== XMLReader::ELEMENT ||
        $reader->localName !== "ServiceLink"
    ) {
        continue;
    }

    $totalServiceLinks++;

    $xml = simplexml_load_string($reader->readOuterXML());

    if (!$xml) {
        continue;
    }

    $vehicleMode = (string)$xml->VehicleMode;

    if ($vehicleMode !== "bus") {
        continue;
    }

    $busLinks++;

    $from = (string)$xml->FromPointRef["ref"];
    $to   = (string)$xml->ToPointRef["ref"];
    $id   = (string)$xml["id"];

    $geometry = [];

    $xml->registerXPathNamespace(
        "gml",
        "http://www.opengis.net/gml/3.2"
    );

    $posList = $xml->xpath(".//gml:posList");

    if ($posList && isset($posList[0])) {

        $geometry = parsePosList(
            (string)$posList[0]
        );
    }

    if (count($geometry) < 2) {
        continue;
    }

    $geometryLinks++;

    $routes[] = [

        "id" => $id,

        "from" => $from,

        "to" => $to,

        "points" => $geometry

    ];

    if ($geometryLinks % 500 === 0) {

        echo "Parsed "
            . $geometryLinks
            . " bus geometries...\n";
    }
}

$reader->close();

if (!is_dir(dirname($output))) {
    mkdir(dirname($output), 0777, true);
}

file_put_contents(
    $output,
    json_encode(
        $routes,
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE
    )
);

echo PHP_EOL;
echo "======================================" . PHP_EOL;
echo "Import complete." . PHP_EOL;
echo "ServiceLinks scanned : " . $totalServiceLinks . PHP_EOL;
echo "Bus ServiceLinks     : " . $busLinks . PHP_EOL;
echo "Geometry exported    : " . count($routes) . PHP_EOL;
echo "Saved to:" . PHP_EOL;
echo $output . PHP_EOL;
echo "======================================" . PHP_EOL;