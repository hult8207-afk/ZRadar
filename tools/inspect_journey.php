<?php

set_time_limit(0);

$file = __DIR__ . "/../data/netex/extracted/line_23_1001_9011023100100000.xml";

$xml = simplexml_load_file($file);

$patterns = $xml->dataObjects
    ->CompositeFrame
    ->frames
    ->ServiceFrame
    ->journeyPatterns
    ->JourneyPattern;

echo "<h2>Journey Patterns: " . count($patterns) . "</h2>";

echo "<pre>";

print_r($patterns[0]);

echo "</pre>";

echo "<hr>";

echo "<pre>";

echo htmlspecialchars($patterns[0]->asXML());

echo "</pre>";