<?php
session_start();
require_once 'config.php';

// Desativa display_errors e ativa logs
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');
error_reporting(E_ALL);

header('Content-Type: application/json');

error_log('Excluir_agendamento: Iniciando execução');

$data = json_decode(file_get_contents('php://input'), true);
if ($data === null || empty($data['agendamento_id']) || empty($_SESSION['usuario_id'])) {
    error_log('Excluir_agendamento: Dados incompletos - agendamento_id: ' . ($data['agendamento_id'] ?? 'não fornecido') . ', usuario_id: ' . ($_SESSION['usuario_id'] ?? 'não logado'));
    echo json_encode(['success' => false, 'error' => 'Dados incompletos']);
    exit;
}

$agendamento_id = intval($data['agendamento_id']);
$usuario_id = $_SESSION['usuario_id'];

if ($conexao->connect_error) {
    error_log('Excluir_agendamento: Falha na conexão com o banco: ' . $conexao->connect_error);
    echo json_encode(['success' => false, 'error' => 'Erro de conexão com o banco']);
    exit;
}

$stmt_check = $conexao->prepare("SELECT usuario_id FROM agendamentos WHERE id = ?");
if (!$stmt_check) {
    error_log('Excluir_agendamento: Erro ao preparar SELECT agendamentos: ' . $conexao->error);
    echo json_encode(['success' => false, 'error' => 'Erro interno no servidor']);
    $conexao->close();
    exit;
}
$stmt_check->bind_param('i', $agendamento_id);
if (!$stmt_check->execute()) {
    error_log('Excluir_agendamento: Erro ao executar SELECT agendamentos: ' . $stmt_check->error);
    echo json_encode(['success' => false, 'error' => 'Erro ao verificar agendamento']);
    $stmt_check->close();
    $conexao->close();
    exit;
}
$result_check = $stmt_check->get_result();
if ($result_check->num_rows === 0) {
    error_log('Excluir_agendamento: Agendamento não encontrado - id: ' . $agendamento_id);
    echo json_encode(['success' => false, 'error' => 'Agendamento não encontrado']);
    $stmt_check->close();
    $conexao->close();
    exit;
}
$row = $result_check->fetch_assoc();
if ($row['usuario_id'] !== $usuario_id) {
    error_log('Excluir_agendamento: Usuário não autorizado - usuario_id: ' . $usuario_id . ', agendamento_usuario_id: ' . $row['usuario_id']);
    echo json_encode(['success' => false, 'error' => 'Você não tem permissão para cancelar este agendamento']);
    $stmt_check->close();
    $conexao->close();
    exit;
}
$stmt_check->close();

$stmt_delete = $conexao->prepare("DELETE FROM agendamentos WHERE id = ?");
if (!$stmt_delete) {
    error_log('Excluir_agendamento: Erro ao preparar DELETE agendamentos: ' . $conexao->error);
    echo json_encode(['success' => false, 'error' => 'Erro interno no servidor']);
    $conexao->close();
    exit;
}
$stmt_delete->bind_param('i', $agendamento_id);
if ($stmt_delete->execute()) {
    error_log('Excluir_agendamento: Sucesso - agendamento_id: ' . $agendamento_id . ', usuario_id: ' . $usuario_id);
    echo json_encode(['success' => true]);
} else {
    error_log('Excluir_agendamento: Erro ao executar DELETE agendamentos: ' . $stmt_delete->error);
    echo json_encode(['success' => false, 'error' => 'Erro ao cancelar agendamento: ' . $stmt_delete->error]);
}
$stmt_delete->close();
$conexao->close();