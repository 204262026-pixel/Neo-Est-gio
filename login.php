<?php
declare(strict_types=1);

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

$email = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';
$senha = isset($_POST['senha']) && is_string($_POST['senha']) ? $_POST['senha'] : '';

if ($email === '' || $senha === '') {
    header('Location: login.html?erro=campos');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: login.html?erro=formato');
    exit;
}

require_once __DIR__ . '/conexao.php';

try {
    $consulta = $pdo->prepare(
        'SELECT id, tipo, nome, email, senha
         FROM usuarios
         WHERE email = :email
         LIMIT 1'
    );
    $consulta->execute(['email' => $email]);
    $usuario = $consulta->fetch();
} catch (PDOException $erro) {
    error_log('Falha ao consultar conta no login: ' . $erro->getMessage());
    header('Location: login.html?erro=indisponivel');
    exit;
}

$senhaValida = $usuario && password_verify($senha, (string) $usuario['senha']);
if (!$senhaValida) {
    header('Location: login.html?erro=credenciais');
    exit;
}

session_regenerate_id(true);
$_SESSION['usuario'] = [
    'id' => (int) $usuario['id'],
    'tipo' => (string) $usuario['tipo'],
    'nome' => (string) $usuario['nome'],
    'email' => (string) $usuario['email'],
];

header('Location: vagas.php');
exit;
