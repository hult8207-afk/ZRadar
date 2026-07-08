<?php

$regionCode = '23';
$regionName = 'Jämtlands län';
$regionConceptId = '65Ms_7r1_RTG';
$limit = 100;
$offset = 0;
$jobs = [];
$total = null;

$outputDir = __DIR__ . '/../data/jobtech/generated';
$outputFile = $outputDir . '/jobs_' . $regionCode . '.json';
$apiBase = 'https://jobsearch.api.jobtechdev.se/search';

if (!is_dir($outputDir)) {
    mkdir($outputDir, 0775, true);
}

function fetchJobSearchPage($url)
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => [
                'Accept: application/json',
                'User-Agent: ZRadar JobTech Importer'
            ],
            'timeout' => 30
        ]
    ]);

    $json = file_get_contents($url, false, $context);

    if ($json === false) {
        throw new RuntimeException('Could not fetch JobSearch URL: ' . $url);
    }

    $data = json_decode($json, true);

    if (!is_array($data)) {
        throw new RuntimeException('Could not decode JobSearch response.');
    }

    return $data;
}

function valueAt($array, $key, $default = '')
{
    return isset($array[$key]) && $array[$key] !== null
        ? $array[$key]
        : $default;
}

function normalizeJob($hit)
{
    $address = $hit['workplace_address'] ?? [];
    $coordinates = $address['coordinates'] ?? null;

    if (!is_array($coordinates) || count($coordinates) < 2) {
        $coordinates = null;
    } else {
        $coordinates = [
            'lon' => (float)$coordinates[0],
            'lat' => (float)$coordinates[1]
        ];
    }

    return [
        'id' => valueAt($hit, 'id'),
        'title' => valueAt($hit, 'headline'),
        'employer' => valueAt($hit['employer'] ?? [], 'name'),
        'municipality' => valueAt($address, 'municipality'),
        'address' => [
            'street' => valueAt($address, 'street_address'),
            'postcode' => valueAt($address, 'postcode'),
            'city' => valueAt($address, 'city'),
            'municipality' => valueAt($address, 'municipality'),
            'region' => valueAt($address, 'region'),
            'country' => valueAt($address, 'country')
        ],
        'coordinates' => $coordinates,
        'occupation' => valueAt($hit['occupation'] ?? [], 'label'),
        'published' => valueAt($hit, 'publication_date'),
        'deadline' => valueAt($hit, 'application_deadline'),
        'url' => valueAt($hit, 'webpage_url')
    ];
}

echo "Fetching active jobs for {$regionName}...\n";

do {
    $query = http_build_query([
        'region' => $regionCode,
        'limit' => $limit,
        'offset' => $offset
    ]);

    $url = $apiBase . '?' . $query;
    $data = fetchJobSearchPage($url);

    if ($total === null) {
        $total = (int)($data['total']['value'] ?? 0);
        echo "JobSearch total: {$total}\n";
    }

    $hits = $data['hits'] ?? [];
    echo "Fetched " . count($hits) . " jobs at offset {$offset}\n";

    foreach ($hits as $hit) {
        $jobs[] = normalizeJob($hit);
    }

    $offset += $limit;
} while (count($hits) === $limit && $offset < $total && $offset <= 2000);

$output = [
    'source' => [
        'name' => 'Arbetsförmedlingen JobTech JobSearch',
        'url' => 'https://jobsearch.api.jobtechdev.se/search'
    ],
    'region' => [
        'code' => $regionCode,
        'name' => $regionName,
        'conceptId' => $regionConceptId
    ],
    'importedAt' => gmdate('c'),
    'total' => count($jobs),
    'apiTotal' => $total,
    'jobs' => $jobs
];

file_put_contents(
    $outputFile,
    json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
);

$withCoordinates = count(array_filter($jobs, function ($job) {
    return $job['coordinates'] !== null;
}));

echo "\n";
echo "=====================================\n";
echo "Import complete\n";
echo "Region: {$regionName} ({$regionCode})\n";
echo "Jobs imported: " . count($jobs) . "\n";
echo "Jobs with coordinates: {$withCoordinates}\n";
echo "Saved to:\n";
echo $outputFile . "\n";
echo "=====================================\n";
