<?php
header('Content-Type: application/json');

$estado = $_GET['estado'] ?? 'São Paulo';
$cidade = $_GET['cidade'] ?? 'São Paulo';

$overpassUrl = "https://overpass-api.de/api/interpreter";
$query = "[out:json];
area['name:pt'='{$cidade}']->.searchArea;
(
  node['shop'='lottery'](area.searchArea);
  way['shop'='lottery'](area.searchArea);
  relation['shop'='lottery'](area.searchArea);
);
out center;";

$options = [
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => 'data=' . urlencode($query),
        'timeout' => 30
    ]
];

$context = stream_context_create($options);
$response = file_get_contents($overpassUrl, false, $context);

if ($response === false) {
    echo json_encode(['error' => 'Falha na requisição à API Overpass']);
    exit;
}

$data = json_decode($response, true);
$results = [];

foreach ($data['elements'] ?? [] as $element) {
    $result = [
        'type' => $element['type'],
        'id' => $element['id'],
        'name' => $element['tags']['name'] ?? 'Sem nome'
    ];
    if ($element['type'] === 'node') {
        $result['lat'] = $element['lat'];
        $result['lon'] = $element['lon'];
    } elseif (isset($element['center'])) {
        $result['lat'] = $element['center']['lat'];
        $result['lon'] = $element['center']['lon'];
    }
    $results[] = $result;
}

echo json_encode($results);