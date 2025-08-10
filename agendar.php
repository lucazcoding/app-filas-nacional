<?php
session_start();
require_once 'config.php';

// Desativa display_errors e ativa logs
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log'); // Ajuste o caminho se necessário
error_reporting(E_ALL);

header('Content-Type: application/json');

// Log inicial para confirmar execução
error_log('Agendar: Iniciando execução');

// Lê o corpo do POST
$data = json_decode(file_get_contents('php://input'), true);
if ($data === null) {
    error_log('Agendar: Erro ao parsear JSON do input');
    echo json_encode(['success' => false, 'error' => 'Erro ao processar dados enviados']);
    exit;
}

// Valida dados de entrada
if (empty($data['api_id']) || empty($_SESSION['usuario_id'])) {
    error_log('Agendar: Dados incompletos - api_id: ' . ($data['api_id'] ?? 'não fornecido') . ', usuario_id: ' . ($_SESSION['usuario_id'] ?? 'não logado'));
    echo json_encode(['success' => false, 'error' => 'Dados incompletos']);
    exit;
}

$api_id = $data['api_id']; // Mantém como string para BIGINT
$usuario_id = $_SESSION['usuario_id'];
$horario = $data['horario'] ?? date('Y-m-d H:i:s');

// Converte horário ISO para formato MySQL DATETIME
try {
    $date = new DateTime($horario);
    $horario = $date->format('Y-m-d H:i:s'); // Formato seguro para MySQL
} catch (Exception $e) {
    error_log('Agendar: Horário inválido - recebido: ' . $horario . ', erro: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Horário inválido']);
    exit;
}

// Verifica conexão
if ($conexao->connect_error) {
    error_log('Agendar: Falha na conexão com o banco: ' . $conexao->connect_error);
    echo json_encode(['success' => false, 'error' => 'Erro de conexão com o banco']);
    exit;
}

// Verifica se api_id existe em lotericas
$stmt_check = $conexao->prepare("SELECT id FROM lotericas WHERE id = ?");
if (!$stmt_check) {
    error_log('Agendar: Erro ao preparar SELECT lotericas: ' . $conexao->error);
    echo json_encode(['success' => false, 'error' => 'Erro interno no servidor']);
    $conexao->close();
    exit;
}
$stmt_check->bind_param('s', $api_id); // 's' para BIGINT seguro
if (!$stmt_check->execute()) {
    error_log('Agendar: Erro ao executar SELECT lotericas: ' . $stmt_check->error);
    echo json_encode(['success' => false, 'error' => 'Erro ao verificar lotérica']);
    $stmt_check->close();
    $conexao->close();
    exit;
}
$result_check = $stmt_check->get_result();
if ($result_check->num_rows == 0) {
    // Insere novo ID em lotericas
    $stmt_insert_lot = $conexao->prepare("INSERT INTO lotericas (id) VALUES (?)");
    if (!$stmt_insert_lot) {
        error_log('Agendar: Erro ao preparar INSERT lotericas: ' . $conexao->error);
        echo json_encode(['success' => false, 'error' => 'Erro ao registrar lotérica']);
        $stmt_check->close();
        $conexao->close();
        exit;
    }
    $stmt_insert_lot->bind_param('s', $api_id); // 's' para BIGINT seguro
    if (!$stmt_insert_lot->execute()) {
        error_log('Agendar: Erro ao executar INSERT lotericas: ' . $stmt_insert_lot->error);
        echo json_encode(['success' => false, 'error' => 'Erro ao registrar lotérica: ' . $stmt_insert_lot->error]);
        $stmt_insert_lot->close();
        $stmt_check->close();
        $conexao->close();
        exit;
    }
    $stmt_insert_lot->close();
}
$stmt_check->close();

// Insere agendamento
$sql = "INSERT INTO agendamentos (loterica_id, usuario_id, horario) VALUES (?, ?, ?)";
$stmt = $conexao->prepare($sql);
if (!$stmt) {
    error_log('Agendar: Erro ao preparar INSERT agendamentos: ' . $conexao->error);
    echo json_encode(['success' => false, 'error' => 'Erro interno no servidor: ' . $conexao->error]);
    $conexao->close();
    exit;
}
$stmt->bind_param('sis', $api_id, $usuario_id, $horario); // 's' para loterica_id (BIGINT)
if ($stmt->execute()) {
    error_log('Agendar: Sucesso - loterica_id: ' . $api_id . ', usuario_id: ' . $usuario_id . ', horario: ' . $horario);
    echo json_encode(['success' => true]);
} else {
    error_log('Agendar: Erro ao executar INSERT agendamentos: ' . $stmt->error);
    echo json_encode(['success' => false, 'error' => 'Erro ao agendar: ' . $stmt->error]);
}
$stmt->close();
$conexao->close();