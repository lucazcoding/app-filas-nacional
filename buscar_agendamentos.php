<?php
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_GET['api_id'])) {
    echo json_encode(['success' => false, 'error' => 'ID da lotérica não informado']);
    exit;
}

$api_id = $_GET['api_id']; // Mantém como string para BIGINT

// Conexão e consulta...
$sql = "SELECT a.id, a.usuario_id, u.nome AS usuario_nome, a.horario
        FROM agendamentos a
        JOIN usuarios u ON u.id = a.usuario_id
        WHERE a.loterica_id = ?
        ORDER BY a.horario ASC";

$stmt = $conexao->prepare($sql);
$stmt->bind_param("s", $api_id); // 's' para BIGINT
if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'error' => 'Erro na consulta: ' . $stmt->error]);
    $stmt->close();
    $conexao->close();
    exit;
}
$result = $stmt->get_result();

$agendamentos = [];
$posicao = 1;
while ($row = $result->fetch_assoc()) {
    $row['posicao'] = $posicao++;
    $agendamentos[] = $row;
}

echo json_encode(['success' => true, 'data' => $agendamentos]);

$stmt->close();
$conexao->close();