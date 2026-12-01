<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Somente um professor autenticado pode cadastrar matérias.
if (empty($_SESSION['cargo_id'])) {
    header('Location: pagina_inicial.php');
    exit;
}

require __DIR__ . '/conexao.php';

$professorId = (string) $_SESSION['cargo_id'];
$nomeProfessor = (string) ($_SESSION['nome'] ?? $professorId);

$totalAlunos = 0;

$erro    = null;
$sucesso = null;

/**
 * Busca uma matéria pelo ID. Usada para preencher o formulário de edição.
 */
function buscarMateria(PDO $conn, string $id): ?array
{
    $stmt = $conn->prepare(
        'SELECT id_sala_materia, professor_id, ano, curso
           FROM sala_materia
          WHERE id_sala_materia = ?'
    );
    $stmt->execute([$id]);

    $row = $stmt->fetch();

    return $row ?: null;
}

if (!($conn instanceof PDO)) {
    $erro = $erro_conexao ?? 'Não foi possível conectar ao banco de dados.';
}


if ($erro === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $idSalaMateria = trim((string) filter_input(INPUT_POST, 'id_sala_materia', FILTER_UNSAFE_RAW));
    $ano           = trim((string) filter_input(INPUT_POST, 'ano', FILTER_UNSAFE_RAW));
    $curso         = trim((string) filter_input(INPUT_POST, 'curso', FILTER_UNSAFE_RAW));
    $editando      = trim((string) filter_input(INPUT_POST, 'editando', FILTER_UNSAFE_RAW));

    if ($idSalaMateria === '' || $ano === '' || $curso === '') {
        $erro = 'Preencha todos os campos da matéria.';
    } elseif ($editando !== '' && $editando !== $idSalaMateria) {
  
        $erro = 'O ID da matéria não pode ser alterado. Exclua e cadastre outra matéria.';
    } else {
        try {
            $sql = 'INSERT INTO sala_materia (professor_id, id_sala_materia, ano, curso)
                    VALUES (?, ?, ?, ?)
                    ON CONFLICT (id_sala_materia) DO UPDATE
                       SET professor_id = EXCLUDED.professor_id,
                           ano          = EXCLUDED.ano,
                           curso        = EXCLUDED.curso';

            $stmt = $conn->prepare($sql);
            $stmt->execute([$professorId, $idSalaMateria, $ano, $curso]);

            $sucesso = $editando === ''
                ? 'Matéria cadastrada com sucesso.'
                : 'Matéria atualizada com sucesso.';
        } catch (PDOException $e) {
            if ($e->getCode() === '23503') {
                $erro = 'O professor informado não existe no banco de dados.';
            } else {
                error_log('Erro ao salvar matéria: ' . $e->getMessage());
                $erro = 'Não foi possível salvar a matéria. Tente novamente.';
            }
        }
    }
}

// ---------------------------------------------------------------------
// Exclusão (por link, com confirmação no navegador)
// ---------------------------------------------------------------------
if ($erro === null && ($_GET['acao'] ?? '') === 'excluir') {
    $idExcluir = trim((string) ($_GET['id'] ?? ''));

    if ($idExcluir === '') {
        $erro = 'Nenhuma matéria foi informada para exclusão.';
    } else {
        try {
            $stmt = $conn->prepare('DELETE FROM sala_materia WHERE id_sala_materia = ?');
            $stmt->execute([$idExcluir]);

            if ($stmt->rowCount() > 0) {
                $sucesso = 'Matéria excluída com sucesso.';
            } else {
                $erro = 'Matéria não encontrada.';
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23503') {
                $erro = 'Não é possível excluir: existem notas vinculadas a esta matéria.';
            } else {
                error_log('Erro ao excluir matéria: ' . $e->getMessage());
                $erro = 'Não foi possível excluir a matéria. Tente novamente.';
            }
        }
    }
}

// ---------------------------------------------------------------------
// Dados para a tela
// ---------------------------------------------------------------------
$materiaEmEdicao = null;
$materias = [];

if ($erro === null) {
    try {
        $idEditar = trim((string) ($_GET['editar'] ?? ''));
        if ($idEditar !== '') {
            $materiaEmEdicao = buscarMateria($conn, $idEditar);
            if ($materiaEmEdicao === null) {
                $erro = 'Matéria não encontrada para edição.';
            }
        }


        $totalAlunos = (int) $conn->query('SELECT COUNT(*) FROM aluno')->fetchColumn();

        // Conta apenas alunos diferentes com nota lançada nessa sala/matéria.
        $materias = $conn->query(
            'SELECT sm.id_sala_materia, sm.ano, sm.curso, sm.professor_id,
                    pr.nome AS professor_nome,
                    (SELECT COUNT(DISTINCT n.aluno_id)
                       FROM notasAlunoSalaMateria n
                      WHERE n.id_sala_materia = sm.id_sala_materia
                        AND n.media IS NOT NULL) AS qtd_alunos
               FROM sala_materia sm
               LEFT JOIN pessoa pr ON pr.cargo_id = sm.professor_id
              ORDER BY sm.id_sala_materia'
        )->fetchAll();
    } catch (PDOException $e) {
        error_log('Erro ao carregar matérias: ' . $e->getMessage());
        $erro = 'Não foi possível carregar as matérias.';
    }
}

$editando = $materiaEmEdicao !== null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Matérias</title>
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
            padding: 30px 15px;
        }

        .main-container {
            width: 100%;
            max-width: 1100px;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        .header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #ffffff;
            padding: 24px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .btn-voltar {
            background-color: #0284c7;
            color: #ffffff;
            text-decoration: none;
            padding: 8px 18px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.9rem;
            white-space: nowrap;
        }

        .btn-voltar:hover {
            background-color: #0369a1;
        }

        .content {
            padding: 24px;
        }

        .alert {
            padding: 12px 14px;
            margin-bottom: 16px;
            border-radius: 7px;
            font-size: 0.92rem;
        }

        .alert-success {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .alert-danger {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 18px;
            margin-bottom: 22px;
            background: #f8fafc;
        }

        .card h3 {
            color: #1e3a8a;
            font-size: 1.05rem;
            margin-bottom: 14px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .form-field label {
            display: block;
            margin-bottom: 6px;
            color: #475569;
            font-size: 0.82rem;
            font-weight: 600;
        }

        .form-field input,
        .form-field select {
            width: 100%;
            min-height: 40px;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.92rem;
            background: #ffffff;
            color: #1e293b;
        }

        .form-field input:focus,
        .form-field select:focus {
            outline: 2px solid #7dd3fc;
            border-color: #0284c7;
        }

        .form-field input[readonly] {
            background: #e2e8f0;
            color: #64748b;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 16px;
            align-items: center;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 8px 18px;
            border: 0;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-primary {
            background: #0284c7;
            color: #ffffff;
        }

        .btn-primary:hover {
            background: #0369a1;
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #334155;
        }

        .btn-secondary:hover {
            background: #cbd5e1;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .custom-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.9rem;
        }

        .custom-table thead tr {
            background: #f8fafc;
            color: #1e3a8a;
            border-bottom: 2px solid #e2e8f0;
        }

        .custom-table th {
            padding: 12px 10px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.72rem;
            letter-spacing: 0.5px;
        }

        .custom-table td {
            padding: 11px 10px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }

        .custom-table tbody tr:hover {
            background: #f0f9ff;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            margin-right: 4px;
        }

        .btn-editar {
            background: #eab308;
            color: #ffffff;
        }

        .btn-excluir {
            background: #ef4444;
            color: #ffffff;
        }

        .empty {
            padding: 18px;
            color: #64748b;
            text-align: center;
        }

        .tag {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .tag-ok {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .tag-pendente {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        @media (max-width: 640px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="main-container">
    <div class="header">
        <h2>Cadastro de Matérias</h2>
        <a href="paginaescolha.php" class="btn-voltar">← Voltar</a>
    </div>

    <div class="content">
        <?php if ($sucesso !== null): ?>
            <div class="alert alert-success"><?= htmlspecialchars($sucesso, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($erro !== null): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($erro === null): ?>
        <div class="card">
            <h3><?= $editando ? 'Editar matéria' : 'Nova matéria' ?></h3>

            <form method="post" action="materias.php">
                <input type="hidden" name="editando" value="<?= $editando ? htmlspecialchars($materiaEmEdicao['id_sala_materia'], ENT_QUOTES, 'UTF-8') : '' ?>">

                <div class="form-grid">
                    <div class="form-field">
                        <label for="id_sala_materia">ID da matéria/sala</label>
                        <input type="text" id="id_sala_materia" name="id_sala_materia"
                               placeholder="Ex.: MAT000"
                               value="<?= $editando ? htmlspecialchars($materiaEmEdicao['id_sala_materia'], ENT_QUOTES, 'UTF-8') : '' ?>"
                               <?= $editando ? 'readonly' : 'required' ?>>
                    </div>

                    <div class="form-field">
                        <label for="ano">Ano letivo</label>
                        <input type="text" id="ano" name="ano" placeholder="Ex.: 2026"
                               value="<?= $editando ? htmlspecialchars($materiaEmEdicao['ano'], ENT_QUOTES, 'UTF-8') : '' ?>"
                               required>
                    </div>

                    <div class="form-field">
                        <label for="curso">Curso</label>
                        <input type="text" id="curso" name="curso" placeholder="Ex.: Informática"
                               value="<?= $editando ? htmlspecialchars($materiaEmEdicao['curso'], ENT_QUOTES, 'UTF-8') : '' ?>"
                               required>
                    </div>

                    <div class="form-field">
                        <label>Professor responsável</label>
                        <input type="text" value="<?= htmlspecialchars($nomeProfessor, ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($professorId, ENT_QUOTES, 'UTF-8') ?>)" readonly>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <?= $editando ? 'Salvar alterações' : 'Cadastrar matéria' ?>
                    </button>
                    <?php if ($editando): ?>
                        <a href="materias.php" class="btn btn-secondary">Cancelar edição</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>ID Matéria/Sala</th>
                        <th>Curso</th>
                        <th>Ano letivo</th>
                        <th>Professor</th>
                        <th>Alunos com nota</th>
                        <th>Faltam notas</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$materias): ?>
                        <tr>
                            <td colspan="7" class="empty">Nenhuma matéria cadastrada ainda.</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($materias as $m): ?>
                        <?php
                        $comNota = (int) $m['qtd_alunos'];
                        $faltam  = max(0, $totalAlunos - $comNota);
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string) $m['id_sala_materia'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= htmlspecialchars((string) ($m['curso'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($m['ano'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($m['professor_nome'] ?? $m['professor_id']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $comNota ?> / <?= $totalAlunos ?></td>
                            <td>
                                <?php if ($faltam === 0): ?>
                                    <span class="tag tag-ok">Completo</span>
                                <?php else: ?>
                                    <span class="tag tag-pendente"><?= $faltam ?> fal<?= $faltam === 1 ? 'ta' : 'tam' ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="materias.php?editar=<?= rawurlencode((string) $m['id_sala_materia']) ?>"
                                   class="btn-action btn-editar">Editar</a>
                                <a href="materias.php?acao=excluir&id=<?= rawurlencode((string) $m['id_sala_materia']) ?>"
                                   class="btn-action btn-excluir"
                                   onclick="return confirm('Tem certeza que deseja excluir esta matéria?');">Excluir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
