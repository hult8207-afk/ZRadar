<?php

header('Content-Type: text/plain');

$config = require __DIR__ . '/../config/config.php';
$apiKey = $config['trafikverket_api_key'];

$url = 'https://api.trafikinfo.trafikverket.se/v2/data.json';

$request = <<<XML
<REQUEST>

    <LOGIN authenticationkey="$apiKey"/>

    <QUERY
        objecttype="Camera"
        namespace="road.infrastructure"
        schemaversion="1.1"
        limit="10000">

        <FILTER>
        </FILTER>

    </QUERY>

</REQUEST>
XML;

$ch = curl_init($url);

curl_setopt_array($ch, [

    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,

    CURLOPT_HTTPHEADER => [

        'Content-Type: text/xml',
        'Accept: application/json'

    ],

    CURLOPT_POSTFIELDS => $request

]);

$response = curl_exec($ch);

if ($response === false) {

    die(curl_error($ch));

}

curl_close($ch);

$dir = __DIR__ . '/../data/trafikverket';

if (!is_dir($dir)) {

    mkdir($dir,0777,true);

}

file_put_contents(

    $dir . '/cameras_raw.json',

    $response

);

echo "Saved cameras_raw.json\n";