<?php

header('Content-Type: application/json');

echo json_encode([
    "status" => "ok",
    "time" => date("H:i:s"),
    "date" => date("Y-m-d")
]);