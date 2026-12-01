<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['cargo_id'])) {
    header('Location: pagina_inicial.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alterar Dados do Aluno</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: #f0f4f8;
            color: #1e293b;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            background-color: #ffffff;
            width: 100%;
            max-width: 600px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        /* Cabeçalho em Azul Escuro */
        .header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #ffffff;
            padding: 24px 30px;
            text-align: center;
        }

        .header h2 {
            font-size: 1.4rem;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .content {
            padding: 30px;
        }

        /* Estilização de Formulários */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-size: 0.9rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }

        .form-control {
            width: 100%;
            padding: 10px 14px;
            font-size: 0.95rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background-color: #f8fafc;
            color: #0f172a;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #0284c7;
            background-color: #ffffff;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 90px;
        }

        /* Alertas de Erro */
        .alert {
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }

        .alert-danger {
            background-color: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .alert-warning {
            background-color: #fffbe3;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        /* Botões */
        .btn-container {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            margin-top: 28px;
        }

        .btn {
            display: inline-block;
            padding: 12px 22px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: center;
        }

        /* Botão Salvar (Azul Claro Vibrante) */
        .btn-salvar {
            background-color: #0284c7;
            color: #ffffff;
            box-shadow: 0 4px 6px -1px rgba(2, 132, 199, 0.2);
            flex: 1;
        }

        .btn-salvar:hover {
            background-color: #0369a1;
            box-shadow: 0 6px 12px -2px rgba(3, 105, 161, 0.3);
            transform: translateY(-1px);
        }

        /* Botão Cancelar (Cinza Neutro) */
        .btn-cancelar {
            background-color: #e2e8f0;
            color: #475569;
            flex: 1;
        }

        .btn-cancelar:hover {
            background-color: #cbd5e1;
            color: #1e293b;
        }
    </style>
</head>
<body>

<div class="container">
    <?php 
    $titulo_pagina = 'Formulário de Alteração de Aluno';


    $aluno_id = trim((string) filter_input(INPUT_GET, 'aluno_id', FILTER_UNSAFE_RAW));
    if ($aluno_id === '') {

        $aluno_id = trim((string) filter_input(INPUT_GET, 'id', FILTER_UNSAFE_RAW));
    }

    $id_sala_materia = trim((string) filter_input(INPUT_GET, 'id_sala_materia', FILTER_UNSAFE_RAW));
    $bimestre = filter_input(INPUT_GET, 'bimestre', FILTER_VALIDATE_INT);

    $mensagemErro = null;
    $rowAluno = false;
    $materiasDisponiveis = [];

    if ($aluno_id === '' || $id_sala_materia === '' || $bimestre === false || $bimestre === null) {
        $mensagemErro = 'O ID do aluno, a matéria e o bimestre precisam ser informados.';
    }

    if ($mensagemErro === null) {
        require __DIR__ . '/conexao.php';

        if (!($conn instanceof PDO)) {
            error_log('Falha de conexão em formalt.php: ' . ($erro_conexao ?? 'motivo desconhecido'));
            $mensagemErro = 'Não foi possível conectar ao banco de dados.';
        } else {
            try {
                $sql = 'SELECT n.aluno_id, p.nome, n.bimestre, n.id_sala_materia,
                               n.media, n.falta, n.presenca,
                               sm.ano AS ano_letivo, sm.curso
                          FROM notasAlunoSalaMateria AS n
                          LEFT JOIN pessoa AS p ON p.cargo_id = n.aluno_id
                          LEFT JOIN sala_materia AS sm ON sm.id_sala_materia = n.id_sala_materia
                         WHERE n.aluno_id = ? AND n.id_sala_materia = ? AND n.bimestre = ?';

                $stmt = $conn->prepare($sql);
                $stmt->execute([$aluno_id, $id_sala_materia, $bimestre]);
                $rowAluno = $stmt->fetch();

                if (!$rowAluno) {
                    $mensagemErro = 'Aluno não encontrado no banco de dados.';
                } else {
                    // Matérias já cadastradas para o campo de seleção.
                    $materiasDisponiveis = $conn->query(
                        'SELECT id_sala_materia, curso, ano
                           FROM sala_materia
                          ORDER BY id_sala_materia'
                    )->fetchAll();
                }
            } catch (PDOException $e) {
                error_log('Erro ao carregar aluno para alteração: ' . $e->getMessage());
                $mensagemErro = 'Não foi possível carregar os dados do aluno.';
            }
        }
    }

    if ($mensagemErro !== null) {
        ?>
        <div class="header">
            <h2>Atenção</h2>
        </div>
        <div class="content">
            <div class="alert alert-danger" role="alert">
                <strong>Não foi possível carregar!</strong><br>
                <?= htmlspecialchars($mensagemErro, ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div class="btn-container">
                <a href="visualizar_geral.php" class="btn btn-cancelar" style="width: 100%;">← Voltar para a Listagem</a>
            </div>
        </div>
        </div></body></html>
        <?php
        exit;
    }
    ?>


    <div class="header">
        <h2><?= $titulo_pagina ?></h2>
    </div>

   
    <div class="content">
        <form action="alterar.php" method="post">
            <input type="hidden" name="aluno_id" id="aluno_id" value="<?= htmlspecialchars($aluno_id, ENT_QUOTES, 'UTF-8') ?>">
  
            <input type="hidden" name="id_sala_materia_original" value="<?= htmlspecialchars((string) $rowAluno['id_sala_materia'], ENT_QUOTES, 'UTF-8') ?>">

            <input type="hidden" name="bimestre_original" value="<?= htmlspecialchars((string) $rowAluno['bimestre'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="nome" class="form-label">Nome do Aluno:</label>
                <input type="text" class="form-control" id="nome" value="<?= htmlspecialchars((string) $rowAluno['nome'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                <small style="display:block; margin-top:6px; color:#64748b;">O nome vem de pessoa e não é alterado aqui.</small>
            </div>

            <div class="form-group">
                <label for="bimestre" class="form-label">Bimestre:</label>
                <input type="number" class="form-control" id="bimestre" name="bimestre" step="1" min="1" max="4" required value="<?= htmlspecialchars((string) $rowAluno['bimestre'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="id_sala_materia" class="form-label">Matéria / Sala:</label>
                <select class="form-control" id="id_sala_materia" name="id_sala_materia" required>
                    <?php foreach ($materiasDisponiveis as $materia): ?>
                        <option value="<?= htmlspecialchars((string) $materia['id_sala_materia'], ENT_QUOTES, 'UTF-8') ?>"
                            <?= (string) $materia['id_sala_materia'] === (string) $rowAluno['id_sala_materia'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string) $materia['id_sala_materia'], ENT_QUOTES, 'UTF-8') ?>
                            — <?= htmlspecialchars((string) ($materia['curso'] ?? 'sem curso'), ENT_QUOTES, 'UTF-8') ?>
                            (<?= htmlspecialchars((string) ($materia['ano'] ?? 'sem ano'), ENT_QUOTES, 'UTF-8') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <small style="display:block; margin-top:6px; color:#64748b;">
                    Curso: <?= htmlspecialchars((string) ($rowAluno['curso'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                    | Ano letivo: <?= htmlspecialchars((string) ($rowAluno['ano_letivo'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                </small>
            </div>

            <div class="form-group">
                <label for="media_nota" class="form-label">Nota Média:</label>
                <input type="number" class="form-control" id="media_nota" name="media_nota" step="0.1" min="0" max="10" required value="<?= htmlspecialchars((string) $rowAluno['media'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="faltas" class="form-label">Faltas:</label>
                <input type="number" class="form-control" id="faltas" name="faltas" step="1" min="0" required value="<?= htmlspecialchars((string) $rowAluno['falta'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="presenca" class="form-label">Presença:</label>
                <input type="number" class="form-control" id="presenca" name="presenca" step="1" min="0" required value="<?= htmlspecialchars((string) $rowAluno['presenca'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="btn-container">
                <a href="visualizar_geral.php" class="btn btn-cancelar">Cancelar</a>
                <button type="submit" class="btn btn-salvar">Gravar Alterações</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>