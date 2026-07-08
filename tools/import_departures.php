<?php

header("Content-Type: text/plain; charset=utf-8");

set_time_limit(0);

$baseDir = __DIR__ . "/../data/netex";
$extractedDir = $baseDir . "/extracted";
$generatedDir = $baseDir . "/generated/departures";
$stopsFile = $extractedDir . "/_stops.xml";
$sharedFile = $extractedDir . "/_shared_data.xml";

if (!file_exists($stopsFile)) {
    die("_stops.xml not found.\n");
}

if (!file_exists($sharedFile)) {
    die("_shared_data.xml not found.\n");
}

if (!is_dir($generatedDir)) {
    mkdir($generatedDir, 0777, true);
}

foreach (glob($generatedDir . "/stop_*.json") as $oldFile) {
    unlink($oldFile);
}

echo "=====================================\n";
echo "ZRadar Departure Importer - Build 019\n";
echo "=====================================\n\n";

$timezone = new DateTimeZone("Europe/Stockholm");
$now = new DateTimeImmutable("now", $timezone);
$horizonDays = 190;
$maxDeparturesPerGroup = 5;

function readXmlElement(XMLReader $reader): ?SimpleXMLElement
{
    $xml = $reader->readOuterXML();

    if ($xml === "") {
        return null;
    }

    $element = simplexml_load_string($xml);

    return $element ?: null;
}

function refValue(SimpleXMLElement $element, string $name): string
{
    return isset($element->{$name})
        ? (string)$element->{$name}["ref"]
        : "";
}

function childText(SimpleXMLElement $element, string $name): string
{
    return isset($element->{$name})
        ? trim((string)$element->{$name})
        : "";
}

function filenameForStop(string $stopId): string
{
    return "stop_" . preg_replace('/[^A-Za-z0-9_-]/', '_', $stopId) . ".json";
}

function parseNetexDate(string $value): ?DateTimeImmutable
{
    if ($value === "") {
        return null;
    }

    return new DateTimeImmutable(substr($value, 0, 10));
}

function parseTimeForDate(DateTimeImmutable $date, string $time, DateTimeZone $timezone): DateTimeImmutable
{
    $parts = explode(":", $time);
    $hour = (int)($parts[0] ?? 0);
    $minute = (int)($parts[1] ?? 0);
    $second = (int)($parts[2] ?? 0);

    $departure = new DateTimeImmutable($date->format("Y-m-d") . " 00:00:00", $timezone);

    if ($hour >= 24) {
        $departure = $departure->modify("+" . intdiv($hour, 24) . " days");
        $hour = $hour % 24;
    }

    return $departure->setTime($hour, $minute, $second);
}

function swedishWeekday(DateTimeImmutable $date): string
{
    $map = [
        "Monday" => "Monday",
        "Tuesday" => "Tuesday",
        "Wednesday" => "Wednesday",
        "Thursday" => "Thursday",
        "Friday" => "Friday",
        "Saturday" => "Saturday",
        "Sunday" => "Sunday"
    ];

    return $map[$date->format("l")];
}

function dayTypeRunsOnDate(array $calendar, string $dayTypeId, DateTimeImmutable $date): bool
{
    if (!isset($calendar[$dayTypeId])) {
        return false;
    }

    $dateKey = $date->format("Y-m-d");
    $dayType = $calendar[$dayTypeId];
    $available = false;

    foreach ($dayType["periods"] as $period) {
        if ($dateKey >= $period["from"] && $dateKey <= $period["to"]) {
            $available = true;
            break;
        }
    }

    if (isset($dayType["dates"][$dateKey])) {
        $available = $dayType["dates"][$dateKey];
    }

    if (!$available) {
        return false;
    }

    $weekday = swedishWeekday($date);

    return in_array($weekday, $dayType["weekdays"], true);
}

function addDeparture(array &$departuresByStop, string $stopId, array $entry): void
{
    if (!isset($departuresByStop[$stopId])) {
        $departuresByStop[$stopId] = [];
    }

    $groupKey = implode("|", [
        $entry["publicCode"],
        $entry["displayName"],
        $entry["headsign"]
    ]);

    if (!isset($departuresByStop[$stopId][$groupKey])) {
        $departuresByStop[$stopId][$groupKey] = [
            "publicCode" => $entry["publicCode"],
            "displayName" => $entry["displayName"],
            "headsign" => $entry["headsign"],
            "items" => []
        ];
    }

    $departuresByStop[$stopId][$groupKey]["items"][] = [
        "timestamp" => $entry["timestamp"],
        "time" => $entry["time"]
    ];

    if (count($departuresByStop[$stopId][$groupKey]["items"]) > 20) {
        usort(
            $departuresByStop[$stopId][$groupKey]["items"],
            fn($a, $b) => $a["timestamp"] <=> $b["timestamp"]
        );

        $departuresByStop[$stopId][$groupKey]["items"] =
            array_slice($departuresByStop[$stopId][$groupKey]["items"], 0, 20);
    }
}

echo "Reading stops and quays...\n";

$stopPlaces = [];
$quayToStop = [];
$reader = new XMLReader();
$reader->open($stopsFile);

while ($reader->read()) {
    if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== "StopPlace") {
        continue;
    }

    $stop = readXmlElement($reader);

    if (!$stop) {
        continue;
    }

    $stopId = (string)$stop["id"];

    $stopPlaces[$stopId] = [
        "id" => $stopId,
        "name" => childText($stop, "Name")
    ];

    if (isset($stop->quays->Quay)) {
        foreach ($stop->quays->Quay as $quay) {
            $quayId = (string)$quay["id"];

            if ($quayId !== "") {
                $quayToStop[$quayId] = $stopId;
            }
        }
    }
}

$reader->close();

echo "Stops: " . count($stopPlaces) . "\n";

echo "Reading shared timetable data...\n";

$destinationDisplays = [];
$scheduledStopToStop = [];
$scheduledStopNames = [];
$dayTypes = [];
$operatingPeriods = [];
$reader = new XMLReader();
$reader->open($sharedFile);

while ($reader->read()) {
    if ($reader->nodeType !== XMLReader::ELEMENT) {
        continue;
    }

    if ($reader->localName === "DestinationDisplay") {
        $display = readXmlElement($reader);

        if (!$display) {
            continue;
        }

        $id = (string)$display["id"];
        $vias = [];

        if (isset($display->vias->Via)) {
            foreach ($display->vias->Via as $via) {
                $viaRef = refValue($via, "DestinationDisplayRef");

                if ($viaRef !== "") {
                    $vias[] = $viaRef;
                }
            }
        }

        $destinationDisplays[$id] = [
            "frontText" => childText($display, "FrontText"),
            "vias" => $vias
        ];

        continue;
    }

    if ($reader->localName === "ScheduledStopPoint") {
        $point = readXmlElement($reader);

        if ($point) {
            $scheduledStopNames[(string)$point["id"]] = childText($point, "Name");
        }

        continue;
    }

    if ($reader->localName === "PassengerStopAssignment") {
        $assignment = readXmlElement($reader);

        if (!$assignment) {
            continue;
        }

        $scheduledStopRef = refValue($assignment, "ScheduledStopPointRef");
        $quayRef = refValue($assignment, "QuayRef");

        if ($scheduledStopRef !== "" && isset($quayToStop[$quayRef])) {
            $scheduledStopToStop[$scheduledStopRef] = $quayToStop[$quayRef];
        }

        continue;
    }

    if ($reader->localName === "DayType") {
        $dayType = readXmlElement($reader);

        if (!$dayType) {
            continue;
        }

        $daysOfWeek = "";

        if (isset($dayType->properties->PropertyOfDay->DaysOfWeek)) {
            $daysOfWeek = trim((string)$dayType->properties->PropertyOfDay->DaysOfWeek);
        }

        $dayTypes[(string)$dayType["id"]] = [
            "weekdays" => $daysOfWeek === "" ? [] : preg_split('/\s+/', $daysOfWeek),
            "periods" => [],
            "dates" => []
        ];

        continue;
    }

    if ($reader->localName === "OperatingPeriod") {
        $period = readXmlElement($reader);

        if (!$period) {
            continue;
        }

        $from = parseNetexDate(childText($period, "FromDate"));
        $to = parseNetexDate(childText($period, "ToDate"));

        if ($from && $to) {
            $operatingPeriods[(string)$period["id"]] = [
                "from" => $from->format("Y-m-d"),
                "to" => $to->format("Y-m-d")
            ];
        }

        continue;
    }

    if ($reader->localName === "DayTypeAssignment") {
        $assignment = readXmlElement($reader);

        if (!$assignment) {
            continue;
        }

        $assignmentId = (string)$assignment["id"];
        $dayTypeId = preg_replace('/_\d{6}$/', '', str_replace("SE:023:DayTypeAssignment:", "SE:023:DayType:", $assignmentId));

        if (!isset($dayTypes[$dayTypeId])) {
            continue;
        }

        $isAvailable = !(
            isset($assignment->isAvailable) &&
            strtolower(trim((string)$assignment->isAvailable)) === "false"
        );

        if (isset($assignment->OperatingPeriodRef)) {
            $periodRef = (string)$assignment->OperatingPeriodRef["ref"];

            if (isset($operatingPeriods[$periodRef]) && $isAvailable) {
                $dayTypes[$dayTypeId]["periods"][] = $operatingPeriods[$periodRef];
            }
        }

        if (isset($assignment->Date)) {
            $date = trim((string)$assignment->Date);

            if ($date !== "") {
                $dayTypes[$dayTypeId]["dates"][$date] = $isAvailable;
            }
        }
    }
}

$reader->close();

foreach ($destinationDisplays as $id => $display) {
    $viaNames = [];

    foreach ($display["vias"] as $viaRef) {
        if (!empty($destinationDisplays[$viaRef]["frontText"])) {
            $viaNames[] = $destinationDisplays[$viaRef]["frontText"];
        }
    }

    $destinationDisplays[$id]["viaNames"] = $viaNames;
}

echo "Destination displays: " . count($destinationDisplays) . "\n";
echo "Stop assignments: " . count($scheduledStopToStop) . "\n";
echo "Day types: " . count($dayTypes) . "\n";

$lineFiles = glob($extractedDir . "/line_*.xml");
sort($lineFiles);

echo "Reading " . count($lineFiles) . " line files...\n";

$departuresByStop = [];
$lineCount = 0;
$journeyCount = 0;

foreach ($lineFiles as $file) {
    $lineCount++;

    if ($lineCount % 25 === 0) {
        echo "  " . $lineCount . " line files...\n";
    }

    $reader = new XMLReader();

    if (!$reader->open($file)) {
        continue;
    }

    $lines = [];
    $routeNames = [];
    $routeToLine = [];
    $patterns = [];

    while ($reader->read()) {
        if ($reader->nodeType !== XMLReader::ELEMENT) {
            continue;
        }

        if ($reader->localName === "Route") {
            $route = readXmlElement($reader);

            if (!$route) {
                continue;
            }

            $routeId = (string)$route["id"];
            $routeToLine[$routeId] = refValue($route, "LineRef");
            $routeNames[$routeId] = childText($route, "Name");

            continue;
        }

        if ($reader->localName === "Line") {
            $line = readXmlElement($reader);

            if (!$line) {
                continue;
            }

            $lineId = (string)$line["id"];
            $lines[$lineId] = [
                "publicCode" => childText($line, "PublicCode"),
                "name" => childText($line, "Name")
            ];

            continue;
        }

        if ($reader->localName === "JourneyPattern") {
            $pattern = readXmlElement($reader);

            if (!$pattern) {
                continue;
            }

            $patternId = (string)$pattern["id"];
            $routeRef = refValue($pattern, "RouteRef");
            $points = [];
            $origin = "";
            $destination = "";
            $destinationRef = "";

            if (isset($pattern->pointsInSequence->StopPointInJourneyPattern)) {
                foreach ($pattern->pointsInSequence->StopPointInJourneyPattern as $point) {
                    $pointId = (string)$point["id"];
                    $scheduledStopRef = refValue($point, "ScheduledStopPointRef");
                    $displayRef = refValue($point, "DestinationDisplayRef");

                    if ($origin === "" && isset($scheduledStopNames[$scheduledStopRef])) {
                        $origin = $scheduledStopNames[$scheduledStopRef];
                    }

                    if (isset($scheduledStopNames[$scheduledStopRef])) {
                        $destination = $scheduledStopNames[$scheduledStopRef];
                    }

                    if ($destinationRef === "" && $displayRef !== "") {
                        $destinationRef = $displayRef;
                    }

                    $points[$pointId] = [
                        "scheduledStopRef" => $scheduledStopRef,
                        "destinationDisplayRef" => $displayRef
                    ];
                }
            }

            $patterns[$patternId] = [
                "routeRef" => $routeRef,
                "lineRef" => $routeToLine[$routeRef] ?? "",
                "routeName" => $routeNames[$routeRef] ?? "",
                "points" => $points,
                "origin" => $origin,
                "destination" => $destination,
                "destinationDisplayRef" => $destinationRef
            ];

            continue;
        }

        if ($reader->localName !== "ServiceJourney") {
            continue;
        }

        $journey = readXmlElement($reader);

        if (!$journey) {
            continue;
        }

        $journeyCount++;
        $patternRef = refValue($journey, "JourneyPatternRef");

        if (!isset($patterns[$patternRef])) {
            continue;
        }

        $pattern = $patterns[$patternRef];
        $line = $lines[$pattern["lineRef"]] ?? null;

        if (!$line) {
            continue;
        }

        $dayTypeIds = [];

        if (isset($journey->dayTypes->DayTypeRef)) {
            foreach ($journey->dayTypes->DayTypeRef as $dayTypeRef) {
                $dayTypeIds[] = (string)$dayTypeRef["ref"];
            }
        }

        if (empty($dayTypeIds) || !isset($journey->passingTimes->TimetabledPassingTime)) {
            continue;
        }

        $display = $destinationDisplays[$pattern["destinationDisplayRef"]] ?? null;
        $destinationText = $display["frontText"] ?? $pattern["destination"];
        $viaNames = $display["viaNames"] ?? [];
        $routeName = $pattern["routeName"];

        if ($routeName === "") {
            $nameParts = array_values(array_filter(array_merge(
                [$pattern["origin"]],
                array_slice($viaNames, 0, 1),
                [$destinationText]
            )));

            $routeName = implode(" - ", array_unique($nameParts));
        }

        if ($routeName === "") {
            $routeName = $line["name"];
        }

        foreach ($journey->passingTimes->TimetabledPassingTime as $passingTime) {
            $stopPointRef = refValue($passingTime, "StopPointInJourneyPatternRef");
            $time = childText($passingTime, "DepartureTime");

            if ($time === "") {
                $time = childText($passingTime, "ArrivalTime");
            }

            if ($time === "" || !isset($pattern["points"][$stopPointRef])) {
                continue;
            }

            $scheduledStopRef = $pattern["points"][$stopPointRef]["scheduledStopRef"];

            if (!isset($scheduledStopToStop[$scheduledStopRef])) {
                continue;
            }

            $stopId = $scheduledStopToStop[$scheduledStopRef];
            $found = 0;

            for ($dayOffset = 0; $dayOffset <= $horizonDays && $found < $maxDeparturesPerGroup; $dayOffset++) {
                $date = $now->modify("+" . $dayOffset . " days");
                $runsOnDate = false;

                foreach ($dayTypeIds as $dayTypeId) {
                    if (dayTypeRunsOnDate($dayTypes, $dayTypeId, $date)) {
                        $runsOnDate = true;
                        break;
                    }
                }

                if (!$runsOnDate) {
                    continue;
                }

                $departure = parseTimeForDate($date, $time, $timezone);

                if ($departure < $now) {
                    continue;
                }

                addDeparture($departuresByStop, $stopId, [
                    "publicCode" => $line["publicCode"],
                    "displayName" => $routeName,
                    "headsign" => $destinationText,
                    "timestamp" => $departure->getTimestamp(),
                    "time" => $departure->format("H:i")
                ]);

                $found++;
            }
        }
    }

    $reader->close();
}

echo "Service journeys scanned: " . $journeyCount . "\n";
echo "Stops with departures: " . count($departuresByStop) . "\n";
echo "Writing per-stop JSON files...\n";

$written = 0;

foreach ($departuresByStop as $stopId => $groups) {
    $outputGroups = [];

    foreach ($groups as $group) {
        usort($group["items"], fn($a, $b) => $a["timestamp"] <=> $b["timestamp"]);

        $times = [];
        $seen = [];
        $firstTimestamp = null;

        foreach ($group["items"] as $item) {
            if (isset($seen[$item["time"]])) {
                continue;
            }

            if ($firstTimestamp === null) {
                $firstTimestamp = $item["timestamp"];
            }

            $times[] = $item["time"];
            $seen[$item["time"]] = true;

            if (count($times) >= $maxDeparturesPerGroup) {
                break;
            }
        }

        if (empty($times)) {
            continue;
        }

        $outputGroups[] = [
            "publicCode" => $group["publicCode"],
            "displayName" => $group["displayName"],
            "headsign" => $group["headsign"],
            "firstTimestamp" => $firstTimestamp,
            "departures" => $times
        ];
    }

    usort($outputGroups, function ($a, $b) {
        return ($a["firstTimestamp"] ?? 0) <=> ($b["firstTimestamp"] ?? 0)
            ?: strnatcmp($a["publicCode"], $b["publicCode"]);
    });

    foreach ($outputGroups as &$group) {
        unset($group["firstTimestamp"]);
    }

    unset($group);

    if (empty($outputGroups)) {
        continue;
    }

    $payload = [
        "stopId" => $stopId,
        "stopName" => $stopPlaces[$stopId]["name"] ?? "",
        "generatedAt" => $now->format(DateTimeInterface::ATOM),
        "groups" => $outputGroups
    ];

    file_put_contents(
        $generatedDir . "/" . filenameForStop($stopId),
        json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );

    $written++;
}

echo "Departure files written: " . $written . "\n";
echo "Saved to:\n" . $generatedDir . "\n";
