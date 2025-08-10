<?php

$localhost = "localhost";
$usuario = "root";
$senha = "root";
$database = "filazero";
$porta = 3307;

$conexao = new mysqli($localhost, $usuario, $senha, $database, $porta);

if ($conexao->connect_error) {
    die("Connection failed: " . $conexao->connect_error);  // Corrigido: $conexao em vez de $mysqli
} 

?>