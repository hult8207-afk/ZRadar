<?php

error_reporting(E_ALL);
ini_set('display_errors',1);

$file = __DIR__ . "/../data/netex/extracted/line_23_1001_9011023100100000.xml";

$xml = simplexml_load_file($file);

echo "<h2>ServiceLinkRef</h2>";

foreach($xml->xpath("//*[local-name()='ServiceLinkRef']") as $ref){

    echo (string)$ref["ref"] . "<br>";

}