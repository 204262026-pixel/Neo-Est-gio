<?php
declare(strict_types=1);

session_start();

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$usuario = $_SESSION['usuario'] ?? null;
if (!is_array($usuario) || !isset($usuario['id'])) {
    header('Location: login.html');
    exit;
}

$vagaIdEntrada = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['vaga_id'] ?? '')
    : ($_GET['vaga'] ?? '');
$vagaId = filter_var($vagaIdEntrada, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$erros = [];
$mensagem = '';
$tipoMensagem = '';
$vaga = null;
$perfil = null;
$jaSeCandidatou = false;
$sucessoCandidatura = false;

if (!isset($_SESSION['candidatura_csrf'])) {
    $_SESSION['candidatura_csrf'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/conexao.php';

if ($vagaId !== false) {
    try {
        $consultaVaga = $pdo->prepare(
            "SELECT id, titulo, empresa, descricao, requisitos, area, cidade, modalidade, bolsa
             FROM vagas
             WHERE id = :id
               AND LOWER(TRIM(COALESCE(status, ''))) IN ('aberta', 'aberto', 'open', 'ativa', 'ativo')
             LIMIT 1"
        );
        $consultaVaga->execute(['id' => $vagaId]);
        $vaga = $consultaVaga->fetch();

        $consultaPerfil = $pdo->prepare(
            'SELECT id, telefone, cidade
             FROM candidatos
             WHERE usuario_id = :usuario_id
             LIMIT 1'
        );
        $consultaPerfil->execute(['usuario_id' => (int) $usuario['id']]);
        $perfil = $consultaPerfil->fetch();

        if ($vaga && $perfil) {
            $consultaCandidatura = $pdo->prepare(
                'SELECT id
                 FROM candidaturas
                 WHERE candidato_id = :candidato_id AND vaga_id = :vaga_id
                 LIMIT 1'
            );
            $consultaCandidatura->execute([
                'candidato_id' => (int) $perfil['id'],
                'vaga_id' => $vagaId,
            ]);
            $jaSeCandidatou = (bool) $consultaCandidatura->fetch();
        }
    } catch (PDOException $erro) {
        error_log('Falha ao carregar dados da candidatura: ' . $erro->getMessage());
        $erros[] = 'Não foi possível carregar esta vaga agora. Tente novamente.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$erros) {
    unset($_SESSION['candidatura_sucesso_vaga_id']);
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : '';
    if (!hash_equals((string) $_SESSION['candidatura_csrf'], $token)) {
        $erros[] = 'A sessão expirou. Recarregue a página e tente novamente.';
    } elseif ($vagaId === false || !$vaga) {
        $erros[] = 'A vaga selecionada não está disponível.';
    } elseif (!$perfil) {
        $erros[] = 'Não foi encontrado um perfil de candidato para sua conta. Crie uma conta antes de se candidatar.';
    } else {
        try {
            $consultaDuplicada = $pdo->prepare(
                'SELECT id
                 FROM candidaturas
                 WHERE candidato_id = :candidato_id AND vaga_id = :vaga_id
                 LIMIT 1'
            );
            $consultaDuplicada->execute([
                'candidato_id' => (int) $perfil['id'],
                'vaga_id' => $vagaId,
            ]);

            if ($jaSeCandidatou || $consultaDuplicada->fetch()) {
                header('Location: candidatura.php?vaga=' . $vagaId . '&duplicada=1', true, 303);
                exit;
            }

            $inserir = $pdo->prepare(
                'INSERT INTO candidaturas (candidato_id, vaga_id)
                 VALUES (:candidato_id, :vaga_id)'
            );
            $inserir->execute([
                'candidato_id' => (int) $perfil['id'],
                'vaga_id' => $vagaId,
            ]);

            $_SESSION['candidatura_sucesso_vaga_id'] = (int) $vagaId;
            header('Location: candidatura.php?vaga=' . $vagaId . '&enviada=1', true, 303);
            exit;
        } catch (PDOException $erro) {
            if ($erro->getCode() === '23000') {
                header('Location: candidatura.php?vaga=' . $vagaId . '&duplicada=1', true, 303);
                exit;
            }

            error_log('Falha ao registrar candidatura: ' . $erro->getMessage());
            $erros[] = 'Não foi possível registrar sua candidatura. Tente novamente.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['enviada']) && $_GET['enviada'] === '1') {
    $vagaConfirmada = $_SESSION['candidatura_sucesso_vaga_id'] ?? null;
    unset($_SESSION['candidatura_sucesso_vaga_id']);
    $sucessoCandidatura = $vaga && $vagaConfirmada === $vagaId;
}

if (!$sucessoCandidatura && $jaSeCandidatou) {
    $mensagem = 'Você já se candidatou a esta vaga.';
    $tipoMensagem = 'mensagem-erro';
}

$tituloVaga = trim((string) ($vaga['titulo'] ?? ''));
$empresaVaga = trim((string) ($vaga['empresa'] ?? '')) ?: 'Empresa não informada';
$cidadeVaga = trim((string) ($vaga['cidade'] ?? '')) ?: 'Cidade não informada';
$modalidadeVaga = trim((string) ($vaga['modalidade'] ?? '')) ?: 'Modalidade não informada';
$areaVaga = trim((string) ($vaga['area'] ?? '')) ?: 'Área não informada';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#F8FAFC">
    <title><?= $sucessoCandidatura ? 'Candidatura enviada | Neo Estágios' : 'Finalize sua candidatura | Neo Estágios' ?></title>
    <link rel="icon" href="Capturar.JPG">
    <link rel="stylesheet" href="Style.css">
    <link rel="stylesheet" href="responsive.css">
    <link rel="stylesheet" href="candidatura.css?v=3">
</head>
<body>
    <header class="header">
        <div class="logo"><img src="logo.png" alt="Logo Neo Estágios"></div>
        <button class="menu-toggle" type="button" aria-controls="menu-principal" aria-expanded="false" aria-label="Abrir menu">
            <span></span><span></span><span></span>
        </button>
        <nav class="menu" id="menu-principal" aria-label="Navegação principal">
            <a href="inicio.html">Início</a>
            <a href="sobre.html">Sobre a Neo</a>
            <a href="empresa.html">Para Empresas</a>
            <a href="vagas.php" class="ativo">Vagas</a>
            <a href="estudante.html">Estudante</a>
            <a href="login.html">Entrar</a>
        </nav>
    </header>

    <main class="candidatura-main<?= $sucessoCandidatura ? ' candidatura-main-sucesso' : '' ?>">
        <div class="candidatura-wrap">
            <?php if ($sucessoCandidatura): ?>
                <section class="sucesso-candidatura-card" aria-labelledby="titulo-sucesso-candidatura">
                    <span class="icone-candidatura-sucesso" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="m6.5 12.5 3.5 3.5 7.5-8" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span class="sucesso-candidatura-etiqueta">Candidatura confirmada</span>
                    <h1 id="titulo-sucesso-candidatura">Candidatura realizada com sucesso!</h1>
                    <p>Seu perfil foi enviado para análise da oportunidade <strong><?= escapar($tituloVaga) ?></strong>.</p>
                    <a class="botao-voltar-vagas" href="vagas.php">Voltar para vagas</a>
                </section>
            <?php else: ?>
                <section class="candidatura-intro">
                    <h1>Finalize sua candidatura</h1>
                    <p>Confira as informações da vaga e confirme seus dados para participar do processo seletivo.</p>
                </section>

                <?php if ($mensagem !== ''): ?>
                    <div class="mensagem-formulario <?= escapar($tipoMensagem) ?>" role="alert"><?= escapar($mensagem) ?></div>
                <?php endif; ?>

                <?php if ($erros): ?>
                    <div class="mensagem-formulario mensagem-erro" role="alert">
                        <?php foreach ($erros as $erro): ?>
                            <p><?= escapar($erro) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!$vaga): ?>
                    <section class="sem-vaga">
                        <p>Esta vaga não está disponível. Volte à lista e escolha uma oportunidade aberta.</p>
                        <a href="vagas.php">Voltar para vagas</a>
                    </section>
                <?php else: ?>
                    <article class="vaga-candidatura-card" aria-labelledby="titulo-vaga-candidatura">
                        <span class="vaga-candidatura-etiqueta">OPORTUNIDADE SELECIONADA</span>
                        <h2 id="titulo-vaga-candidatura"><?= escapar($tituloVaga) ?></h2>
                        <dl class="vaga-candidatura-detalhes">
                            <div class="vaga-candidatura-dado">
                                <span class="vaga-candidatura-icone" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none"><path d="M4 20V7h16v13M8 7V4h8v3M4 11h16M9 11v9m6-9v9" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </span>
                                <div><dt>Empresa</dt><dd><?= escapar($empresaVaga) ?></dd></div>
                            </div>
                            <div class="vaga-candidatura-dado">
                                <span class="vaga-candidatura-icone" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="10" r="2.2" stroke="currentColor" stroke-width="1.7"/></svg>
                                </span>
                                <div><dt>Cidade</dt><dd><?= escapar($cidadeVaga) ?></dd></div>
                            </div>
                            <div class="vaga-candidatura-dado">
                                <span class="vaga-candidatura-icone" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.7"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </span>
                                <div><dt>Modalidade</dt><dd><?= escapar($modalidadeVaga) ?></dd></div>
                            </div>
                            <div class="vaga-candidatura-dado">
                                <span class="vaga-candidatura-icone" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none"><path d="M4 19V5m0 14h16M8 15l3-4 3 2 5-7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </span>
                                <div><dt>Área profissional</dt><dd><?= escapar($areaVaga) ?></dd></div>
                            </div>
                        </dl>
                    </article>

                    <?php if ($perfil): ?>
                        <section class="dados-candidato-card" aria-labelledby="titulo-dados-candidato">
                            <div class="dados-candidato-cabecalho">
                                <div>
                                    <h2 id="titulo-dados-candidato">Seus dados</h2>
                                    <p>Confira as informações vinculadas à sua conta.</p>
                                </div>
                            </div>
                            <dl class="dados-candidato-grid">
                                <div class="dados-candidato-item">
                                    <dt>Nome completo</dt>
                                    <dd><?= escapar((string) ($usuario['nome'] ?? 'Não informado')) ?></dd>
                                </div>
                                <div class="dados-candidato-item">
                                    <dt>E-mail</dt>
                                    <dd><?= escapar((string) ($usuario['email'] ?? 'Não informado')) ?></dd>
                                </div>
                                <div class="dados-candidato-item">
                                    <dt>Telefone</dt>
                                    <dd><?= escapar(trim((string) ($perfil['telefone'] ?? '')) ?: 'Não informado') ?></dd>
                                </div>
                                <div class="dados-candidato-item">
                                    <dt>Cidade</dt>
                                    <dd><?= escapar(trim((string) ($perfil['cidade'] ?? '')) ?: 'Não informada') ?></dd>
                                </div>
                            </dl>
                        </section>

                        <?php if ($jaSeCandidatou): ?>
                            <div class="candidatura-ja-enviada" role="status">
                                <span>Esta candidatura já foi registrada para sua conta.</span>
                                <a class="form-voltar" href="vagas.php">Voltar para vagas</a>
                            </div>
                        <?php else: ?>
                            <section class="confirmacao-candidatura" aria-labelledby="titulo-confirmacao-candidatura">
                                <div class="confirmacao-candidatura-cabecalho">
                                    <span class="confirmacao-candidatura-icone" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none"><path d="M12 3.5 19 7v5c0 4.2-2.9 7.5-7 9-4.1-1.5-7-4.8-7-9V7l7-3.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </span>
                                    <div>
                                        <h2 id="titulo-confirmacao-candidatura">Confirme sua candidatura</h2>
                                        <p>Confira seus dados antes de confirmar. Seu perfil será enviado para análise desta oportunidade.</p>
                                    </div>
                                </div>
                                <form class="form-acoes" action="candidatura.php" method="post">
                                    <input type="hidden" name="vaga_id" value="<?= escapar((string) $vagaId) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= escapar((string) $_SESSION['candidatura_csrf']) ?>">
                                    <a class="form-voltar" href="vagas.php">Voltar para vagas</a>
                                    <button class="form-enviar" type="submit">Confirmar candidatura</button>
                                </form>
                            </section>
                        <?php endif; ?>
                    <?php elseif (!$erros): ?>
                        <div class="mensagem-formulario mensagem-erro" role="alert">
                            Não foi encontrado um perfil de candidato para sua conta. Crie uma conta antes de se candidatar.
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>

    <footer class="rodape">
        <div class="container">
            <div class="rodape-base">
                <p>© 2026 Neo Estágios. Todos os direitos reservados.</p>
            </div>
        </div>
    </footer>
    <script src="responsive.js"></script>
</body>
</html>
