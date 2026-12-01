<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Somente um professor autenticado pode ver a listagem.
if (empty($_SESSION['cargo_id'])) {
    header('Location: pagina_inicial.php');
    exit;
}

$professorId = (string) $_SESSION['cargo_id'];

$busca             = $_GET['busca'] ?? '';
$bimestreInformado = $_GET['bimestre'] ?? '';
$materia           = $_GET['materia'] ?? '';
$curso             = $_GET['curso'] ?? '';

// Inicializa a mensagem de erro e a lista que receberá os alunos encontrados.
$erro = '';
$registros = [];

// Garante que os filtros recebidos sejam textos simples, e não valores de outros tipos.
if (
    !is_string($busca)
    || !is_string($bimestreInformado)
    || !is_string($materia)
    || !is_string($curso)
) {
    $busca = '';
    $bimestreInformado = '';
    $materia = '';
    $curso = '';
    $erro = 'Os filtros informados são inválidos.';
}

// Remove espaços extras antes e depois dos filtros.
$busca             = trim($busca);
$bimestreInformado = trim($bimestreInformado);
$materia           = trim($materia);
$curso             = trim($curso);
$bimestre = null;

// Valida o bimestre apenas quando o usuário preencheu esse filtro.
if ($erro === '' && $bimestreInformado !== '') {
    $bimestreValidado = filter_var($bimestreInformado, FILTER_VALIDATE_INT);

    if ($bimestreValidado === false || $bimestreValidado < 1 || $bimestreValidado > 4) {
        $erro = 'Informe um bimestre entre 1 e 4.';
    } else {
        $bimestre = $bimestreValidado;
    }
}

// Só tenta acessar o banco se os filtros não apresentarem erros.
if ($erro === '') {
    // Inclui o arquivo de conexão 
    require __DIR__ . '/conexao.php';

    // Verifica se o arquivo de conexão disponibilizou uma conexão PDO válida.
    if (!($conn instanceof PDO)) {
        error_log('Falha ao carregar a listagem de alunos: ' . ($erro_conexao ?? 'motivo desconhecido'));
        $erro = 'Não foi possível conectar ao banco de dados.';
    } else {
        try {
            // Separam-se as partes dinâmicas da consulta dos valores dos filtros.
            $condicoes = [];
            $parametros = [];

            $condicoes[] = 'sm.professor_id = :professor_id';
            $parametros['professor_id'] = $professorId;

            if ($busca !== '') {
                $condicoes[] = '(p.nome ILIKE :busca_nome OR CAST(n.aluno_id AS TEXT) ILIKE :busca_id)';
                $parametros['busca_nome'] = '%' . $busca . '%';
                $parametros['busca_id'] = '%' . $busca . '%';
            }

            if ($bimestre !== null) {
                $condicoes[] = 'n.bimestre = :bimestre';
                $parametros['bimestre'] = $bimestre;
            }

            if ($materia !== '') {
                $condicoes[] = 'n.id_sala_materia ILIKE :materia';
                $parametros['materia'] = '%' . $materia . '%';
            }

            if ($curso !== '') {
                $condicoes[] = 'sm.curso ILIKE :curso';
                $parametros['curso'] = '%' . $curso . '%';
            }

            $sql = 'SELECT n.aluno_id, p.nome, n.bimestre, n.id_sala_materia,
                           n.media AS media_nota, n.falta AS faltas, n.presenca,
                           sm.ano AS ano_letivo, sm.curso
                      FROM notasAlunoSalaMateria AS n
                      LEFT JOIN aluno AS a ON a.aluno_id = n.aluno_id
                      LEFT JOIN pessoa AS p ON p.cargo_id = n.aluno_id
                      LEFT JOIN sala_materia AS sm ON sm.id_sala_materia = n.id_sala_materia';

            // Combina o filtro de professor com os filtros preenchidos pelo usuário.
            if ($condicoes) {
                $sql .= ' WHERE ' . implode(' AND ', $condicoes);
            }

            // Mantém a ordem da listagem estável pelo nome, bimestre e ID.
            $sql .= ' ORDER BY p.nome, n.bimestre, n.aluno_id';

            // Prepara e executa a consulta com parâmetros, evitando inserir os filtros diretamente no SQL.
            $stmt = $conn->prepare($sql);
            $stmt->execute($parametros);
            // Guarda todas as linhas retornadas para exibição no HTML.
            $registros = $stmt->fetchAll();
        } catch (PDOException $e) {
            // Registra detalhes técnicos no log e mostra uma mensagem genérica ao usuário.
            error_log('Falha na consulta da listagem de alunos: ' . $e->getMessage());
            $erro = 'Não foi possível carregar os registros. Tente novamente mais tarde.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Listagem de Alunos</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Remove margens e espaçamentos padrão e padroniza o cálculo das dimensões. */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        /* Centraliza o conteúdo e define o fundo e o espaçamento externo da página. */
        body {
            background-color: #f0f4f8;
            color: #1e293b;
            padding: 30px 15px;
            display: flex;
            justify-content: center;
        }

        /* Define o cartão principal, seu limite de largura, fundo, borda e sombra. */
        .main-container {
            width: 100%;
            max-width: 1100px;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        /* Organiza o título e o link de retorno em uma faixa de cabeçalho. */
        .header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #ffffff;
            padding: 24px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Formata o título da página. */
        .header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        /* Estiliza o link de retorno e sua animação ao passar o cursor. */
        .btn-voltar {
            background-color: #0284c7;
            color: #ffffff;
            text-decoration: none;
            padding: 8px 18px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(2, 132, 199, 0.2);
        }

        .btn-voltar:hover {
            background-color: #0369a1;
            transform: translateY(-1px);
        }

        /* Cria o espaçamento interno da área principal. */
        .content {
            padding: 24px;
        }

        /* Organiza os campos e botões dos filtros em uma grade. */
        .search-panel {
            display: grid;
            grid-template-columns: minmax(200px, 2fr) minmax(100px, 0.8fr) minmax(140px, 1fr) minmax(140px, 1fr) auto auto;
            gap: 12px;
            align-items: end;
            padding: 18px;
            margin-bottom: 18px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
        }

        /* Exibe cada rótulo de filtro acima do respectivo campo. */
        .search-field label {
            display: block;
            margin-bottom: 6px;
            color: #475569;
            font-size: 0.82rem;
            font-weight: 600;
        }

        /* Padroniza a aparência e o tamanho dos campos de busca. */
        .search-field input {
            width: 100%;
            min-height: 40px;
            padding: 8px 10px;
            color: #1e293b;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.9rem;
        }

        /* Destaca o campo que está selecionado para digitação. */
        .search-field input:focus {
            outline: 2px solid #7dd3fc;
            border-color: #0284c7;
        }

        /* Estilos compartilhados pelos botões de pesquisa e limpeza. */
        .search-button,
        .clear-button {
            display: inline-flex;
            min-height: 40px;
            align-items: center;
            justify-content: center;
            padding: 8px 14px;
            border: 0;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        /* Define as cores do botão de pesquisa e a mudança ao passar o cursor. */
        .search-button {
            color: #ffffff;
            background: #0284c7;
        }

        .search-button:hover {
            background: #0369a1;
        }

        /* Define as cores do link que remove os filtros e sua mudança ao passar o cursor. */
        .clear-button {
            color: #334155;
            background: #e2e8f0;
        }

        .clear-button:hover {
            background: #cbd5e1;
        }

        /* Formata o texto que informa quantos registros foram encontrados. */
        .list-summary {
            margin-bottom: 14px;
            color: #475569;
            font-size: 0.9rem;
        }

        /* Apresenta mensagens de erro com destaque visual. */
        .notice {
            padding: 12px 14px;
            margin-bottom: 16px;
            border-radius: 7px;
            color: #991b1b;
            background: #fef2f2;
            border: 1px solid #fecaca;
        }

        /* Permite rolagem horizontal quando a tabela não couber na tela. */
        .table-responsive {
            overflow-x: auto;
        }

        /* Ajusta a tabela para ocupar a largura disponível e alinhar seu conteúdo. */
        .custom-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.92rem;
        }

        /* Diferencia visualmente o cabeçalho da tabela das linhas de dados. */
        .custom-table thead tr {
            background-color: #f8fafc;
            color: #1e3a8a;
            border-bottom: 2px solid #e2e8f0;
        }

        /* Formata os títulos das colunas. */
        .custom-table th {
            padding: 14px 12px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }

        /* Define espaçamento, cor e separadores das células de dados. */
        .custom-table td {
            padding: 12px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }

        /* Realça a linha da tabela sob o cursor. */
        .custom-table tbody tr:hover {
            background-color: #f0f9ff;
        }

        /* Organiza e padroniza os links de ação em cada linha. */
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            transition: opacity 0.2s;
        }

        /* Aparência do botão para editar um aluno. */
        .btn-editar {
            background-color: #eab308;
            color: #ffffff;
        }

        .btn-editar:hover {
            background-color: #ca8a04;
        }

        /* Aparência do botão para excluir um aluno. */
        .btn-excluir {
            background-color: #ef4444;
            color: #ffffff;
        }

        .btn-excluir:hover {
            background-color: #dc2626;
        }

        /* Mantém os links de ação lado a lado com um pequeno espaço entre eles. */
        .actions-cell {
            display: flex;
            gap: 6px;
        }

        /* Em telas menores, distribui os filtros em duas colunas. */
        @media (max-width: 760px) {
            .search-panel {
                grid-template-columns: 1fr 1fr;
            }
        }

        /* Em telas muito estreitas, empilha os filtros e reduz os espaçamentos. */
        @media (max-width: 480px) {
            .header {
                gap: 12px;
                padding: 20px;
            }

            .content {
                padding: 16px;
            }

            .search-panel {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>


<div class="main-container">
    <div class="header">
        <h2>Listagem de Alunos</h2>
       
        <a href="paginaescolha.php" class="btn-voltar">← Voltar</a>
    </div>

    <div class="content">

        <?php if ($erro !== ''): ?>
            <div class="notice" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>


        <form class="search-panel" method="get" action="visualizar_geral.php">
            <div class="search-field">
                <label for="busca">Nome ou ID do aluno</label>
                <input type="search" id="busca" name="busca" value="<?= htmlspecialchars($busca, ENT_QUOTES, 'UTF-8') ?>" placeholder="Digite o nome ou ID">
            </div>
            <div class="search-field">
                <label for="bimestre">Bimestre</label>
                <input type="number" id="bimestre" name="bimestre" min="1" max="4" value="<?= htmlspecialchars($bimestreInformado, ENT_QUOTES, 'UTF-8') ?>" placeholder="Todos">
            </div>
            <div class="search-field">
                <label for="materia">Matéria/Sala</label>
                <input type="search" id="materia" name="materia" value="<?= htmlspecialchars($materia, ENT_QUOTES, 'UTF-8') ?>" placeholder="Digite a matéria ou sala">
            </div>
            <div class="search-field">
                <label for="curso">Curso</label>
                <input type="search" id="curso" name="curso" value="<?= htmlspecialchars($curso, ENT_QUOTES, 'UTF-8') ?>" placeholder="Digite o curso">
            </div>

            <button class="search-button" type="submit">Pesquisar</button>

            <a class="clear-button" href="visualizar_geral.php">Limpar</a>
        </form>

        <?php if ($erro === ''): ?>
            <p class="list-summary">
                <?= count($registros) ?> registro<?= count($registros) === 1 ? '' : 's' ?> encontrado<?= count($registros) === 1 ? '' : 's' ?>.
            </p>
        <?php endif; ?>


        <div class="table-responsive">
            <table class="custom-table">

                <thead>
                    <tr>
                        <th style="width: 8%;">ID</th>
                        <th style="width: 17%;">Nome</th>
                        <th style="width: 12%;">Curso</th>
                        <th style="width: 7%;">Ano Letivo</th>
                        <th style="width: 7%;">Bimestre</th>
                        <th style="width: 11%;">Matéria/Sala</th>
                        <th style="width: 7%;">Nota</th>
                        <th style="width: 7%;">Faltas</th>
                        <th style="width: 7%;">Presença</th>
                        <th style="width: 12%;">Ações</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($erro === '' && !$registros): ?>
                    <tr>
                        <td colspan="10">Nenhum registro corresponde aos filtros informados.</td>
                    </tr>
                    <?php endif; ?>

                    <?php foreach ($registros as $row): ?>
                    <tr>

                        <td><strong>#<?= htmlspecialchars((string) ($row["aluno_id"] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars((string) ($row["nome"] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($row["curso"] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($row["ano_letivo"] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($row["bimestre"] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($row["id_sala_materia"] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($row["media_nota"] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($row["faltas"] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($row["presenca"] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>


                            <?php
                            $chaveRegistro = http_build_query([
                                'aluno_id'        => (string) $row['aluno_id'],
                                'id_sala_materia' => (string) $row['id_sala_materia'],
                                'bimestre'        => (string) $row['bimestre'],
                            ]);
                            ?>
                            <div class="actions-cell">
                                <a href="formalt.php?<?= htmlspecialchars($chaveRegistro, ENT_QUOTES, 'UTF-8') ?>" class="btn-action btn-editar">
                                    Editar
                                </a>
          
                                <a href="excluir.php?<?= htmlspecialchars($chaveRegistro, ENT_QUOTES, 'UTF-8') ?>" class="btn-action btn-excluir" onclick="return confirm('Tem certeza que deseja excluir?');">
                                    Excluir
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>