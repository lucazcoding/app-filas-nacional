<?php
require_once 'config.php';
header('Content-Type: application/json');

// Parâmetros
$estado = $_GET['estado'] ?? 'Não informado';
$cidade = $_GET['cidade'] ?? 'Não informado';

// Consulta API Overpass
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
if (!isset($data['elements'])) {
    echo json_encode(['error' => 'Resposta da API inválida']);
    exit;
}

// Insere IDs únicos no banco
$inserted = 0;
foreach ($data['elements'] as $element) {
    $id = $element['id'] ?? null;
    if (!$id) continue;

    // Verifica se já existe
    $stmt = $conexao->prepare("SELECT id FROM lotericas WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows == 0) {
        // Insere novo
        $stmtInsert = $conexao->prepare("INSERT INTO lotericas (id) VALUES (?)");
        $stmtInsert->bind_param("i", $id);
        if ($stmtInsert->execute()) $inserted++;
        $stmtInsert->close();
    }
    $stmt->close();
}

echo json_encode(['success' => true, 'inserted' => $inserted]);