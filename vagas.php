<?php
declare(strict_types=1);

require_once __DIR__ . '/conexao.php';

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$vagas = [];
$erroCarregamento = '';

try {
    $consulta = $pdo->query(
        "SELECT id, titulo, empresa, descricao, requisitos, curso, area, cidade, modalidade, bolsa, data_publicacao
         FROM vagas
         WHERE LOWER(TRIM(COALESCE(status, ''))) IN ('aberta', 'aberto', 'open', 'ativa', 'ativo')
         ORDER BY data_publicacao DESC, id DESC"
    );
    $vagas = $consulta->fetchAll();
} catch (PDOException $erro) {
    error_log('Falha ao carregar vagas: ' . $erro->getMessage());
    http_response_code(503);
    $erroCarregamento = 'Não foi possível carregar as vagas agora. Tente novamente mais tarde.';
}

$cidades = [];
$cursos = [];
$areas = [];
$modalidades = [];
foreach ($vagas as $vaga) {
    $cidade = trim((string) ($vaga['cidade'] ?? ''));
    if ($cidade !== '') {
        $cidades[$cidade] = $cidade;
    }

    foreach (explode(',', (string) ($vaga['curso'] ?? '')) as $curso) {
        $curso = trim($curso);
        if ($curso !== '') {
            $cursos[mb_strtolower($curso, 'UTF-8')] = $curso;
        }
    }

    $area = trim((string) ($vaga['area'] ?? ''));
    if ($area !== '') {
        $areas[$area] = $area;
    }

    $modalidade = trim((string) ($vaga['modalidade'] ?? ''));
    if ($modalidade !== '') {
        $modalidades[$modalidade] = $modalidade;
    }
}
natcasesort($cidades);
natcasesort($cursos);
natcasesort($areas);
natcasesort($modalidades);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#F8FAFC">
    <link rel="icon" href="Capturar.JPG">
    <link rel="stylesheet" href="Style.css">
    <link rel="stylesheet" href="estudante.css">
    <link rel="stylesheet" href="responsive.css">
    <link rel="stylesheet" href="candidatura.css">
    <link rel="stylesheet" href="vagas-filtros.css">
    <title>Vagas | Neo Estágios</title>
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

    <main>
        <form class="search-bar filtros-vagas" id="filtrosVagas" aria-label="Filtros de vagas">
            <div class="search-group">
                <label for="filtro-cidade">Cidade</label>
                <select id="filtro-cidade" class="search-select" name="cidade">
                    <option value="">Todas as cidades</option>
                    <?php foreach ($cidades as $cidade): ?>
                        <option value="<?= escapar($cidade) ?>"><?= escapar($cidade) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="search-group">
                <label for="filtro-curso">Curso ou formação</label>
                <select id="filtro-curso" class="search-select" name="curso">
                    <option value="">Todos os cursos</option>
                    <?php foreach ($cursos as $curso): ?>
                        <option value="<?= escapar($curso) ?>"><?= escapar($curso) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="search-group">
                <label for="filtro-area">Área profissional</label>
                <select id="filtro-area" class="search-select" name="area">
                    <option value="">Todas as áreas</option>
                    <?php foreach ($areas as $area): ?>
                        <option value="<?= escapar($area) ?>"><?= escapar($area) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="search-group">
                <label for="filtro-modalidade">Modalidade</label>
                <select id="filtro-modalidade" class="search-select" name="modalidade">
                    <option value="">Todas as modalidades</option>
                    <?php foreach ($modalidades as $modalidade): ?>
                        <option value="<?= escapar($modalidade) ?>"><?= escapar($modalidade) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filtros-acoes">
                <button class="btn-search" type="submit">Pesquisar vagas</button>
                <button class="btn-clear" type="reset">Limpar filtros</button>
            </div>
        </form>

        <?php if ($erroCarregamento !== ''): ?>
            <p class="mensagem-formulario mensagem-erro" role="alert"><?= escapar($erroCarregamento) ?></p>
        <?php elseif (!$vagas): ?>
            <p class="mensagem-formulario" role="status">Não há vagas abertas no momento. Volte em breve para conferir novas oportunidades.</p>
        <?php else: ?>
            <p class="resultado-vagas" id="resultadoVagas" role="status" aria-live="polite"></p>
            <p class="mensagem-formulario sem-resultados" id="semResultados" role="status" hidden>Nenhuma vaga corresponde a esses filtros. Experimente outros critérios.</p>
            <section class="vagas-grid" id="vagasContainer" aria-label="Vagas abertas">
                <?php foreach ($vagas as $vaga): ?>
                    <?php
                    $cursoTexto = trim((string) ($vaga['curso'] ?? ''));
                    $cursosAceitos = array_values(array_filter(array_map('trim', explode(',', $cursoTexto))));
                    $cidadeTexto = trim((string) ($vaga['cidade'] ?? ''));
                    $areaTexto = trim((string) ($vaga['area'] ?? ''));
                    $modalidadeTexto = trim((string) ($vaga['modalidade'] ?? ''));
                    $timestampPublicacao = strtotime((string) ($vaga['data_publicacao'] ?? ''));
                    $dataPublicacao = $timestampPublicacao !== false
                        ? date('d/m/Y', $timestampPublicacao)
                        : 'Data não informada';
                    $bolsa = $vaga['bolsa'] !== null
                        ? 'R$ ' . number_format((float) $vaga['bolsa'], 2, ',', '.')
                        : 'A combinar';
                    ?>
                    <article
                        class="vaga-card"
                        data-cidade="<?= escapar($cidadeTexto) ?>"
                        data-curso="<?= escapar(implode('|', $cursosAceitos)) ?>"
                        data-area="<?= escapar($areaTexto) ?>"
                        data-modalidade="<?= escapar($modalidadeTexto) ?>"
                    >
                        <h2 class="vaga-titulo"><?= escapar((string) $vaga['titulo']) ?></h2>
                        <div class="vaga-info"><span class="icone">🏢</span><span><span class="label">Empresa:</span> <span class="valor"><?= escapar((string) $vaga['empresa']) ?></span></span></div>
                        <?php if ($cidadeTexto !== ''): ?>
                            <div class="vaga-info"><span class="icone">📍</span><span><span class="label">Local:</span> <span class="valor"><?= escapar($cidadeTexto) ?></span></span></div>
                        <?php endif; ?>
                        <?php if ($areaTexto !== ''): ?>
                            <div class="vaga-info"><span class="icone">💼</span><span><span class="label">Área:</span> <span class="valor"><?= escapar($areaTexto) ?></span></span></div>
                        <?php endif; ?>
                        <?php if ($cursoTexto !== ''): ?>
                            <div class="vaga-info"><span class="icone">📚</span><span><span class="label">Cursos aceitos:</span> <span class="valor"><?= escapar($cursoTexto) ?></span></span></div>
                        <?php endif; ?>
                        <?php if ($modalidadeTexto !== ''): ?>
                            <div class="vaga-info"><span class="icone">🕒</span><span><span class="label">Modalidade:</span> <span class="valor"><?= escapar($modalidadeTexto) ?></span></span></div>
                        <?php endif; ?>
                        <div class="vaga-info"><span class="icone">💰</span><span><span class="label">Bolsa:</span> <span class="valor"><?= escapar($bolsa) ?></span></span></div>
                        <div class="vaga-info"><span class="icone">📅</span><span><span class="label">Publicada em:</span> <span class="valor"><?= escapar($dataPublicacao) ?></span></span></div>
                        <?php if (!empty($vaga['descricao'])): ?>
                            <div class="vaga-info"><span class="icone">ℹ️</span><span><span class="label">Descrição:</span> <span class="valor"><?= nl2br(escapar((string) $vaga['descricao'])) ?></span></span></div>
                        <?php endif; ?>
                        <?php if (!empty($vaga['requisitos'])): ?>
                            <div class="vaga-info"><span class="icone">✅</span><span><span class="label">Requisitos:</span> <span class="valor"><?= nl2br(escapar((string) $vaga['requisitos'])) ?></span></span></div>
                        <?php endif; ?>
                        <a class="btn-candidatar" href="candidatura.php?vaga=<?= escapar((string) $vaga['id']) ?>">Candidatar-se</a>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>

    <footer class="rodape">
        <div class="container">
            <div class="rodape-base">
                <p>© 2026 Neo Estágios. Todos os direitos reservados.</p>
            </div>
        </div>
    </footer>
    <script src="vagas.js"></script>
    <script src="responsive.js"></script>
</body>
</html>
