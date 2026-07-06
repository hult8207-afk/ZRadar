<?php

header('Content-Type: text/plain');

$config = require __DIR__ . '/../config/config.php';
$apiKey = $config['trafikverket_api_key'];

$url = 'https://api.trafikinfo.trafikverket.se/v2/data.json';

$request = <<<XML
<REQUEST>
    <LOGIN authenticationkey="$apiKey"/>

    <QUERY
        objecttype="Rastplatser"
        namespace="vägdata.vis_dk_o"
        schemaversion="1.2"
        limit="1000000">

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
    die("cURL error: " . curl_error($ch));
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

$dir = __DIR__ . '/../data/trafikverket';

if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

$file = $dir . '/restareas_raw.json';

file_put_contents($file, $response);

echo "HTTP Status: {$httpCode}\n";
echo "Saved to: {$file}\n\n";
echo $response;