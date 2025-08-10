<?php
session_start();
require_once 'config.php';

// Se já estiver logado, redireciona para home.php (exemplo)
if (isset($_SESSION['usuario_id'])) {
    header('Location: home.php');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $conexao->real_escape_string($_POST['email']);
    $senha = $_POST['senha'];

    // Buscar usuário no banco
    $sql = "SELECT id, nome, senha FROM usuarios WHERE email = '$email' LIMIT 1";
    $resultado = $conexao->query($sql);

    if ($resultado && $resultado->num_rows == 1) {
        $usuario = $resultado->fetch_assoc();

        // Verificar senha (supondo que a senha esteja em texto puro, mas ideal usar password_hash)
        if ($senha === $usuario['senha']) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            header('Location: home.php');
            exit;
        } else {
            $erro = "Senha incorreta.";
        }
    } else {
        $erro = "Usuário não encontrado.";
    }   
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<title>Fila Zero - Login</title>
</head>
<body>
<h2>Login</h2>
<?php if ($erro) echo "<p style='color:red;'>$erro</p>"; ?>
<form method="POST" action="">
    <label>Email:</label><br />
    <input type="email" name="email" required /><br /><br />
    <label>Senha:</label><br />
    <input type="password" name="senha" required /><br /><br />
    <button type="submit">Entrar</button>
</form>
</body>
</html>
