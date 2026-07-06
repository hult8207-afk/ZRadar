<?php

header("Content-Type: text/plain; charset=utf-8");

set_time_limit(0);

$routesFile = __DIR__ . "/../data/netex/generated/routes.json";
$netexFolder = __DIR__ . "/../data/netex/extracted";
$outputFile = __DIR__ . "/../data/netex/generated/buslines.json";

if (!file_exists($routesFile)) {
    die("routes.json not found.\nRun import_routes.php first.\n");
}

if (!is_dir($netexFolder)) {
    die("NeTEx extracted folder not found.\n");
}

echo "=====================================\n";
echo "ZRadar Bus Line Importer - Build 015\n";
echo "=====================================\n\n";

/*
|--------------------------------------------------------------------------
| Build ServiceLink lookup
|--------------------------------------------------------------------------
|
| routes.json contains geometry, but buslines.json must not. Scan the file
| line by line and keep only ServiceLink IDs so memory stays predictable.
|
*/

echo "Loading ServiceLink lookup...\n";

$geometryLookup = [];
$handle = fopen($routesFile, "r");

if (!$handle) {
    die("Unable to open routes.json\n");
}

while (($line = fgets($handle)) !== false) {
    if (preg_match('/"id"\s*:\s*"([^"]+)"/', $line, $match)) {
        $geometryLookup[$match[1]] = true;
    }
}

fclose($handle);

if (empty($geometryLookup)) {
    die("No ServiceLink IDs found in routes.json\n");
}

echo "Loaded " . count($geometryLookup) . " ServiceLink IDs\n";

$files = glob($netexFolder . "/line_*.xml");

sort($files);

echo "Found " . count($files) . " line files\n\n";

$busLines = [];
$totalRouteVariants = 0;
$skippedWithoutLinks = 0;
$skippedWithoutGeometry = 0;

function readElement(XMLReader $reader): ?SimpleXMLElement
{
    $xml = $reader->readOuterXML();

    if ($xml === "") {
        return null;
    }

    $element = simplexml_load_string($xml);

    return $element ?: null;
}

foreach ($files as $file) {
    echo "Reading " . basename($file) . "\n";

    $reader = new XMLReader();

    if (!$reader->open($file)) {
        echo "  Unable to open file, skipped.\n";
        continue;
    }

    $lines = [];
    $routeToLine = [];

    while ($reader->read()) {
        if ($reader->nodeType !== XMLReader::ELEMENT) {
            continue;
        }

        if ($reader->localName === "Line") {
            $line = readElement($reader);

            if (!$line) {
                continue;
            }

            $id = (string)$line["id"];

            $lines[$id] = [
                "id" => $id,
                "publicCode" => (string)$line->PublicCode,
                "name" => (string)$line->Name,
                "routes" => []
            ];

            continue;
        }

        if ($reader->localName === "Route") {
            $route = readElement($reader);

            if (!$route) {
                continue;
            }

            $routeId = (string)$route["id"];
            $lineRef = (string)$route->LineRef["ref"];

            if ($routeId !== "" && $lineRef !== "") {
                $routeToLine[$routeId] = $lineRef;
            }

            continue;
        }

        if ($reader->localName !== "JourneyPattern") {
            continue;
        }

        $pattern = readElement($reader);

        if (!$pattern) {
            continue;
        }

        if (!isset($pattern->linksInSequence)) {
            $skippedWithoutLinks++;
            continue;
        }

        $routeRef = (string)$pattern->RouteRef["ref"];

        if (!isset($routeToLine[$routeRef])) {
            continue;
        }

        $lineId = $routeToLine[$routeRef];

        if (!isset($lines[$lineId])) {
            continue;
        }

        $serviceLinks = [];

        foreach ($pattern->linksInSequence->ServiceLinkInJourneyPattern as $link) {
            $serviceLinkId = (string)$link->ServiceLinkRef["ref"];

            if ($serviceLinkId === "" || !isset($geometryLookup[$serviceLinkId])) {
                continue;
            }

            $serviceLinks[] = $serviceLinkId;
        }

        if (empty($serviceLinks)) {
            $skippedWithoutGeometry++;
            continue;
        }

        $lines[$lineId]["routes"][] = [
            "routeId" => $routeRef,
            "serviceLinks" => $serviceLinks
        ];

        $totalRouteVariants++;
    }

    $reader->close();

    foreach ($lines as $line) {
        if (!empty($line["routes"])) {
            $busLines[] = $line;
        }
    }
}

echo PHP_EOL;
echo "Writing buslines.json..." . PHP_EOL;

if (!is_dir(dirname($outputFile))) {
    mkdir(dirname($outputFile), 0777, true);
}

file_put_contents(
    $outputFile,
    json_encode(
        $busLines,
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    )
);

echo PHP_EOL;
echo "======================================" . PHP_EOL;
echo "Import complete." . PHP_EOL;
echo "Bus lines                 : " . count($busLines) . PHP_EOL;
echo "Route variants            : " . $totalRouteVariants . PHP_EOL;
echo "Skipped without links     : " . $skippedWithoutLinks . PHP_EOL;
echo "Skipped without geometry  : " . $skippedWithoutGeometry . PHP_EOL;
echo "Saved to:" . PHP_EOL;
echo $outputFile . PHP_EOL;
echo "======================================" . PHP_EOL;
