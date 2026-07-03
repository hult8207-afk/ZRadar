<?php

header('Content-Type: application/json; charset=utf-8');

$feeds = [

    [
        "url" => "https://polisen.se/aktuellt/rss/jamtland/handelser-rss---jamtland/",
        "type" => "incident"
    ],

    [
        "url" => "https://polisen.se/aktuellt/rss/jamtland/nyheter-rss---jamtland/",
        "type" => "news"
    ]

];

$result = [];

foreach ($feeds as $feed) {

    $xml = @simplexml_load_file($feed["url"]);

    if (!$xml) {
        continue;
    }

    foreach ($xml->channel->item as $item) {

        $rssTitle = trim((string)$item->title);

        $published = strtotime((string)$item->pubDate);

        $title = $rssTitle;
        $municipality = "";

        // Remove "Uppdaterad YYYY-MM-DD HH:MM:SS "
        $rssTitle = preg_replace(
            '/^Uppdaterad\s+\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}\s+/u',
            '',
            $rssTitle
        );

        // Match:
        // 3 juli 11.38, Fylleri, Östersund

        if (preg_match('/^\d+\s+\S+\s+\d{2}\.\d{2},\s*(.+?),\s*(.+)$/u', $rssTitle, $m)) {

            $title = trim($m[1]);
            $municipality = trim($m[2]);

        }

        $result[] = [

            "id" => md5((string)$item->link),

            "type" => $feed["type"],

            "category" => "police",

            "title" => $title,

            "municipality" => $municipality,

            "summary" => strip_tags((string)$item->description),

            "timestamp" => $published,

            "date" => date("j M", $published),

            "time" => date("H:i", $published),

            "url" => (string)$item->link,

            "source" => "Polisen"

        ];

    }

}

/*
    Sort newest first.
*/

usort($result, function ($a, $b) {

    return $b["timestamp"] <=> $a["timestamp"];

});

echo json_encode(
    $result,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
);