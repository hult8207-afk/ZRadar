<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

$file = __DIR__ . "/../data/netex/extracted/_stops.xml";

$xml = simplexml_load_file($file);

if(!$xml){
    die("Could not load XML");
}

$ns = $xml->getDocNamespaces(true);

echo "<h2>Namespaces</h2><pre>";
print_r($ns);
echo "</pre>";

$xml->registerXPathNamespace("n",$ns[""]);

echo "<h2>StopPlaces found</h2>";

$stops = $xml->xpath("//n:StopPlace");

echo count($stops);

echo "<hr>";

echo "<h2>First StopPlace</h2>";

echo "<pre>";
print_r($stops[0]);
echo "</pre>";