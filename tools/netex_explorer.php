<?php

header('Content-Type: text/html; charset=utf-8');

$directory = realpath(__DIR__ . '/../data/netex/extracted');

if (!$directory) {
    die("Could not locate Netex directory.");
}

$files = array_filter(scandir($directory), function ($file) use ($directory) {
    return is_file($directory . DIRECTORY_SEPARATOR . $file);
});

sort($files);

$selected = $_GET['file'] ?? reset($files);

$xmlFile = $directory . DIRECTORY_SEPARATOR . basename($selected);

if (!file_exists($xmlFile)) {
    die("File not found:<br>" . htmlspecialchars($xmlFile));
}

$xml = simplexml_load_file($xmlFile);

if (!$xml) {
    die("Could not parse XML.");
}

function walk(SimpleXMLElement $node, int $depth = 0)
{
    foreach ($node->children() as $child) {

        $name = $child->getName();

        echo str_repeat("&nbsp;&nbsp;&nbsp;&nbsp;", $depth);

        echo "<strong>" . htmlspecialchars($name) . "</strong>";

        foreach ($child->attributes() as $key => $value) {

            echo " <span style='color:#0a6;'>";

            echo htmlspecialchars($key);

            echo "=\"";

            echo htmlspecialchars((string)$value);

            echo "\"</span>";
        }

        echo "<br>";

        $expandAll = [
            'lines',
            'routes',
            'journeyPatterns',
            'vehicleJourneys',
            'Line',
            'Route',
            'JourneyPattern',
            'ServiceJourneyPattern',
            'VehicleJourney'
        ];

        if (in_array($name, $expandAll)) {

            walk($child, $depth + 1);

        } elseif ($depth < 4) {

            walk($child, $depth + 1);
        }
    }
}

?>
<!DOCTYPE html>
<html lang="sv">

<head>

<meta charset="utf-8">

<title>NeTEx Explorer</title>

<style>

body{
    font-family:Arial,sans-serif;
    margin:20px;
    background:#f4f4f4;
}

h1{
    margin-top:0;
}

select{
    font-size:15px;
    padding:6px;
    min-width:500px;
}

.container{
    background:white;
    padding:20px;
    border-radius:8px;
    box-shadow:0 0 8px rgba(0,0,0,.15);
}

.output{
    font-family:Consolas,monospace;
    font-size:14px;
    line-height:1.4;
}

</style>

</head>

<body>

<div class="container">

<h1>NeTEx Explorer</h1>

<form>

<select name="file" onchange="this.form.submit()">

<?php

foreach ($files as $file) {

    $selectedText = ($file == $selected) ? "selected" : "";

    echo "<option $selectedText>";

    echo htmlspecialchars($file);

    echo "</option>";
}

?>

</select>

</form>

<hr>

<h2><?php echo htmlspecialchars($selected); ?></h2>

<div class="output">

<?php

walk($xml);

?>

</div>

</div>

</body>

</html>