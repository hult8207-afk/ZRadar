<?php

header("Content-Type: text/plain");

set_time_limit(0);

$routesFile = __DIR__ . "/../data/netex/generated/routes.json";
$netexFolder = __DIR__ . "/../data/netex/extracted";
$outputFile = __DIR__ . "/../data/netex/generated/buslines.json";

if (!file_exists($routesFile)) {
    die("routes.json not found.\nRun import_routes.php first.\n");
}

echo "=====================================\n";
echo "ZRadar Bus Line Importer\n";
echo "=====================================\n\n";

echo "Loading geometry...\n";

$routeGeometry = json_decode(
    file_get_contents($routesFile),
    true
);

if (!$routeGeometry) {
    die("Unable to load routes.json\n");
}

/*
|--------------------------------------------------------------------------
| Build ServiceLink lookup
|--------------------------------------------------------------------------
*/

$geometryLookup = [];

foreach ($routeGeometry as $segment) {

    $geometryLookup[$segment["id"]] = $segment;
}

echo "Loaded " . count($geometryLookup) . " ServiceLinks\n";

/*
|--------------------------------------------------------------------------
| Find all line files
|--------------------------------------------------------------------------
*/

$files = glob($netexFolder . "/line_*.xml");

sort($files);

echo "Found " . count($files) . " line files\n\n";

$busLines = [];

$totalRoutes = 0;

foreach ($files as $file) {

    echo "Reading " . basename($file) . "\n";

    $xml = simplexml_load_file($file);

    if (!$xml) {
        continue;
    }

    $serviceFrame =
        $xml
        ->dataObjects
        ->CompositeFrame
        ->frames
        ->ServiceFrame;

    /*
    |--------------------------------------------------------------------------
    | Read all lines
    |--------------------------------------------------------------------------
    */

    $lines = [];

    foreach ($serviceFrame->lines->Line as $line) {

        $id = (string)$line["id"];

        $lines[$id] = [

            "id" => $id,

            "publicCode" => (string)$line->PublicCode,

            "name" => (string)$line->Name,

            "transportMode" => (string)$line->TransportMode,

            "routes" => []

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Route -> Line lookup
    |--------------------------------------------------------------------------
    */

    $routeToLine = [];

    foreach ($serviceFrame->routes->Route as $route) {

        $routeId = (string)$route["id"];

        $lineRef = (string)$route->LineRef["ref"];

        $routeToLine[$routeId] = $lineRef;
    }

    /*
    |--------------------------------------------------------------------------
    | JourneyPatterns
    |--------------------------------------------------------------------------
    */

    foreach ($serviceFrame->journeyPatterns->JourneyPattern as $pattern) {

        $routeRef = (string)$pattern->RouteRef["ref"];

        if (!isset($routeToLine[$routeRef])) {
            continue;
        }

        $lineId = $routeToLine[$routeRef];

        if (!isset($lines[$lineId])) {
            continue;
        }

        $points = [];

        foreach (
            $pattern
            ->linksInSequence
            ->ServiceLinkInJourneyPattern as $link
        ) {

            $serviceLink =
                (string)$link
                ->ServiceLinkRef["ref"];

            if (!isset($geometryLookup[$serviceLink])) {
                continue;
            }

            $geometry =
                $geometryLookup[$serviceLink]["points"];
                            /*
            |--------------------------------------------------------------------------
            | Merge geometry
            |--------------------------------------------------------------------------
            */

            if (empty($points)) {

                $points = $geometry;

            } else {

                /*
                 * Avoid duplicate coordinate where two
                 * ServiceLinks join.
                 */

                if (
                    end($points) ==
                    $geometry[0]
                ) {

                    array_shift($geometry);

                }

                $points = array_merge(
                    $points,
                    $geometry
                );
            }

        }

        /*
        |--------------------------------------------------------------------------
        | Store completed route
        |--------------------------------------------------------------------------
        */

        if (count($points) > 1) {

            $lines[$lineId]["routes"][] = [

                "routeId" => $routeRef,

                "points" => $points

            ];

            $totalRoutes++;

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Store lines
    |--------------------------------------------------------------------------
    */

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
        JSON_UNESCAPED_UNICODE

    )

);

echo PHP_EOL;
echo "======================================" . PHP_EOL;
echo "Import complete." . PHP_EOL;
echo "Bus lines      : " . count($busLines) . PHP_EOL;
echo "Route variants : " . $totalRoutes . PHP_EOL;
echo "Saved to:" . PHP_EOL;
echo $outputFile . PHP_EOL;
echo "======================================" . PHP_EOL;