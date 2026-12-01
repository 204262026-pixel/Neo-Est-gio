<?php
declare(strict_types=1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cadastro.html', true, 303);
    exit;
}

require_once __DIR__ . '/conexao.php';

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function valorPost(string $campo): string
{
    return isset($_POST[$campo]) && is_string($_POST[$campo])
        ? trim($_POST[$campo])
        : '';
}

$erros = [];
$sucesso = false;
$estado = 'validacao';
$etiqueta = 'Quase lá';
$titulo = 'Revise seus dados';
$descricao = 'Confira as informações abaixo e tente novamente para criar sua conta.';
$nome = '';
$email = '';
$telefone = '';
$cidade = '';

$nome = valorPost('nome');
$email = valorPost('email');
$telefone = valorPost('telefone');
$cidade = valorPost('cidade');
$senha = isset($_POST['senha']) && is_string($_POST['senha']) ? $_POST['senha'] : '';
$confirmarSenha = isset($_POST['confirmar-senha']) && is_string($_POST['confirmar-senha'])
    ? $_POST['confirmar-senha']
    : '';

if ($nome === '' || mb_strlen($nome, 'UTF-8') > 150) {
    $erros[] = 'Informe seu nome (até 150 caracteres).';
}
if ($email === '' || mb_strlen($email, 'UTF-8') > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erros[] = 'Informe um endereço de e-mail válido (até 150 caracteres).';
}
if ($telefone === '' || mb_strlen($telefone, 'UTF-8') > 20) {
    $erros[] = 'Informe seu telefone (até 20 caracteres).';
}
if ($cidade === '' || mb_strlen($cidade, 'UTF-8') > 100) {
    $erros[] = 'Informe sua cidade (até 100 caracteres).';
}
if (mb_strlen($senha, 'UTF-8') < 8) {
    $erros[] = 'A senha deve ter pelo menos 8 caracteres.';
}
if ($senha !== $confirmarSenha) {
    $erros[] = 'A senha e a confirmação precisam ser iguais.';
}

if (!$erros) {
    try {
        $pdo->beginTransaction();

        $comandoUsuario = $pdo->prepare(
            'INSERT INTO usuarios (nome, email, senha, tipo)
             VALUES (:nome, :email, :senha, :tipo)'
        );
        $comandoUsuario->execute([
            'nome' => $nome,
            'email' => $email,
            'senha' => password_hash($senha, PASSWORD_DEFAULT),
            'tipo' => 'candidato',
        ]);

        $usuarioId = (int) $pdo->lastInsertId();
        $comandoCandidato = $pdo->prepare(
            'INSERT INTO candidatos (usuario_id, telefone, cidade)
             VALUES (:usuario_id, :telefone, :cidade)'
        );
        $comandoCandidato->execute([
            'usuario_id' => $usuarioId,
            'telefone' => $telefone,
            'cidade' => $cidade,
        ]);

        $pdo->commit();
        $sucesso = true;
        $estado = 'sucesso';
        $etiqueta = 'Cadastro concluído';
        $titulo = 'Cadastro realizado com sucesso!';
        $descricao = 'Sua conta foi criada. Agora você já pode entrar e se candidatar às vagas.';
    } catch (PDOException $erro) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($erro->getCode() === '23000' && (int) ($erro->errorInfo[1] ?? 0) === 1062) {
            $estado = 'duplicado';
            $etiqueta = 'Conta já existente';
            $titulo = 'Este e-mail já possui uma conta';
            $descricao = 'Entre na sua conta ou tente novamente com outro endereço de e-mail.';
        } else {
            error_log('Falha ao criar conta de candidato: ' . $erro->getMessage());
            $estado = 'falha';
            $etiqueta = 'Não foi possível concluir';
            $titulo = 'Não foi possível criar sua conta agora';
            $descricao = 'Ocorreu um problema temporário. Tente novamente em instantes.';
        }
    }
}

if ($erros) {
    $etiqueta = 'Confira os campos';
    $titulo = 'Revise seus dados';
    $descricao = 'Algumas informações precisam de atenção antes de continuar.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#F8FAFC">
    <title><?= escapar($titulo) ?> | Neo Estágios</title>
    <link rel="icon" href="Capturar.JPG">
    <link rel="stylesheet" href="cadastro.css">
    <link rel="stylesheet" href="responsive.css">
    <link rel="stylesheet" href="sucesso-cadastro.css">
</head>
<body>
    <main class="cadastro resultado-cadastro resultado-<?= escapar($estado) ?>">
        <div class="resultado-conteudo">
            <a class="resultado-marca" href="inicio.html" aria-label="Neo Estágios - página inicial">
                <img src="logo.png" alt="Neo Estágios">
            </a>
            <section class="resultado-card" aria-labelledby="titulo-resultado">
                <div class="resultado-icone" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" focusable="false">
                        <?php if ($sucesso): ?>
                            <path d="m6.5 12.5 3.6 3.6 7.5-8" />
                        <?php elseif ($estado === 'duplicado'): ?>
                            <path d="M12 8v5m0 3.5v.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z" />
                        <?php else: ?>
                            <path d="M12 8v5m0 3.5v.01M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z" />
                        <?php endif; ?>
                    </svg>
                </div>
                <p class="resultado-etiqueta"><?= escapar($etiqueta) ?></p>
                <h1 id="titulo-resultado"><?= escapar($titulo) ?></h1>
                <p class="resultado-descricao"><?= escapar($descricao) ?></p>

                <?php if ($erros): ?>
                    <div class="resultado-erros" role="alert" aria-labelledby="titulo-erros">
                        <h2 id="titulo-erros">Confira estes itens</h2>
                        <ul>
                            <?php foreach ($erros as $erro): ?>
                                <li><?= escapar($erro) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="resultado-acoes">
                    <?php if ($sucesso): ?>
                        <a class="botao-resultado botao-primario" href="login.html">
                            Entrar na minha conta <span aria-hidden="true">→</span>
                        </a>
                        <a class="link-resultado" href="inicio.html">Voltar ao início</a>
                    <?php elseif ($estado === 'duplicado'): ?>
                        <a class="botao-resultado botao-primario" href="login.html">
                            Fazer login <span aria-hidden="true">→</span>
                        </a>
                        <a class="botao-resultado botao-secundario" href="cadastro.html">Tentar novamente</a>
                    <?php else: ?>
                        <a class="botao-resultado botao-primario" href="cadastro.html">Tentar novamente</a>
                        <a class="link-resultado" href="login.html">Fazer login</a>
                    <?php endif; ?>
                </div>
            </section>
            <p class="resultado-rodape">Neo Estágios <span aria-hidden="true">·</span> Conectando talentos a oportunidades</p>
        </div>
    </main>
</body>
</html>
