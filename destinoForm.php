<?php
// ---------------------------------------------------------------------
// Processa o cadastro antes de imprimir o HTML
// ---------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// O professor logado é o responsável pela matéria/sala.
if (empty($_SESSION['cargo_id'])) {
    header('Location: pagina_inicial.php');
    exit;
}

$alunoId       = trim((string) filter_input(INPUT_POST, 'aluno_id', FILTER_UNSAFE_RAW));
$nome          = trim((string) filter_input(INPUT_POST, 'nome', FILTER_UNSAFE_RAW));
$ano           = filter_input(INPUT_POST, 'ano', FILTER_VALIDATE_INT);
$curso         = trim((string) filter_input(INPUT_POST, 'curso', FILTER_UNSAFE_RAW));
$idSalaMateria = trim((string) filter_input(INPUT_POST, 'id_sala_materia', FILTER_UNSAFE_RAW));
$bimestre      = filter_input(INPUT_POST, 'bimestre', FILTER_VALIDATE_INT);
$mediaNota     = filter_input(INPUT_POST, 'media_nota', FILTER_VALIDATE_FLOAT);
$faltas        = filter_input(INPUT_POST, 'faltas', FILTER_VALIDATE_INT);
$presenca      = filter_input(INPUT_POST, 'presenca', FILTER_VALIDATE_INT);

$professorId = (string) $_SESSION['cargo_id'];

$erro    = null;
$sucesso = false;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $erro = 'Acesse esta página pelo formulário de cadastro.';
} elseif (
    $alunoId === ''
    || $nome === ''
    || $ano === false || $ano === null || $ano < 0
    || $curso === ''
    || $idSalaMateria === ''
    || $bimestre === false || $bimestre === null || $bimestre < 1 || $bimestre > 4
    || $mediaNota === false || $mediaNota === null || $mediaNota < 0 || $mediaNota > 10
    || $faltas === false || $faltas === null || $faltas < 0
    || $presenca === false || $presenca === null || $presenca < 0
) {
    $erro = 'Preencha todos os campos com valores válidos.';
} else {
    require __DIR__ . '/conexao.php';

    if (!($conn instanceof PDO)) {
        error_log('Falha de conexão em destinoForm.php: ' . ($erro_conexao ?? 'motivo desconhecido'));
        $erro = 'Não foi possível conectar ao banco de dados.';
    } else {
        try {
            /*
             * A tabela aluno possui chave estrangeira para pessoa (aluno_id -> cargo_id).
             * Portanto o aluno só pode ter notas se já estiver cadastrado em pessoa.
             */
            $stmtPessoa = $conn->prepare('SELECT nome FROM pessoa WHERE cargo_id = ?');
            $stmtPessoa->execute([$alunoId]);
            $pessoa = $stmtPessoa->fetch();

            if (!$pessoa) {
                $erro = 'O aluno com ID "' . $alunoId . '" não está cadastrado em pessoa. '
                      . 'Cadastre a pessoa antes de inserir as notas.';
            } else {
                // Cadastra matéria e aluno juntos: se uma etapa falhar, nada é gravado.
                $conn->beginTransaction();

                /*
                 * A matéria pode já existir. Nesse caso, apenas atualizamos o curso
                 * e o ano letivo. O professor responsável é preservado.
                 */
                $sqlMateria = 'INSERT INTO sala_materia
                                  (professor_id, id_sala_materia, ano, curso)
                               VALUES (?, ?, ?, ?)
                               ON CONFLICT (id_sala_materia) DO UPDATE
                                  SET ano   = EXCLUDED.ano,
                                      curso = EXCLUDED.curso';

                $stmtMateria = $conn->prepare($sqlMateria);
                $stmtMateria->execute([
                    $professorId,
                    $idSalaMateria,
                    (string) $ano,
                    $curso,
                ]);

                /*
                 * No modelo novo, aluno guarda só a identificação (e anoIngresso).
                 * As notas ficam em notasAlunoSalaMateria, com chave
                 * (aluno_id, id_sala_materia, bimestre).
                 */
                $sqlAluno = 'INSERT INTO aluno (aluno_id, anoIngresso)
                             VALUES (?, ?)
                             ON CONFLICT (aluno_id) DO NOTHING';

                $stmtAluno = $conn->prepare($sqlAluno);
                $stmtAluno->execute([$alunoId, (string) $ano]);

                $sqlNota = 'INSERT INTO notasAlunoSalaMateria
                               (aluno_id, id_sala_materia, bimestre, media, falta, presenca)
                            VALUES (?, ?, ?, ?, ?, ?)
                            ON CONFLICT (aluno_id, id_sala_materia, bimestre) DO UPDATE
                               SET media    = EXCLUDED.media,
                                   falta    = EXCLUDED.falta,
                                   presenca = EXCLUDED.presenca';

                $stmtNota = $conn->prepare($sqlNota);
                $stmtNota->execute([
                    $alunoId,
                    $idSalaMateria,
                    $bimestre,
                    $mediaNota,
                    $faltas,
                    $presenca,
                ]);

                $conn->commit();
                $sucesso = true;
            }
        } catch (PDOException $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log('Erro ao cadastrar aluno: ' . $e->getMessage());

            if ($e->getCode() === '23503') {
                $erro = 'O aluno, a matéria ou o professor responsável não existe no banco de dados.';
            } else {
                $erro = 'Não foi possível salvar os dados no banco. Tente novamente.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultado do Cadastro</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #1a0099;
        }
        .card-custom {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .status-icon {
            font-size: 3rem;
        }
    </style>
</head>
<body class="py-5">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">

            <?php if ($sucesso): ?>
                <div class="card card-custom bg-white p-4 text-center">
                    <div class="text-success mb-2">
                        <i class="bi bi-check-circle-fill status-icon"></i>
                    </div>
                    <h3 class="fw-bold text-success mb-1">Cadastro Realizado!</h3>
                    <p class="text-muted mb-4">As informações do aluno foram salvas com sucesso no sistema.</p>

                    <div class="bg-light p-3 rounded-3 text-start mb-4">
                        <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3">Resumo dos Dados</h6>
                        <ul class="list-group list-group-flush rounded-2">
                            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-person me-2 text-primary"></i>ID Aluno:</span>
                                <strong>#<?= htmlspecialchars($alunoId, ENT_QUOTES, 'UTF-8') ?></strong>
                            </li>
                            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-person-badge me-2 text-primary"></i>Nome:</span>
                                <strong><?= htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') ?></strong>
                            </li>
                            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-calendar me-2 text-primary"></i>Ano Letivo:</span>
                                <strong><?= htmlspecialchars((string) $ano, ENT_QUOTES, 'UTF-8') ?></strong>
                            </li>
                            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-mortarboard me-2 text-primary"></i>Curso:</span>
                                <strong><?= htmlspecialchars($curso, ENT_QUOTES, 'UTF-8') ?></strong>
                            </li>
                            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-journal-bookmark me-2 text-primary"></i>ID Matéria/Sala:</span>
                                <strong><?= htmlspecialchars($idSalaMateria, ENT_QUOTES, 'UTF-8') ?></strong>
                            </li>
                            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-calendar2-week me-2 text-primary"></i>Bimestre:</span>
                                <strong><?= htmlspecialchars((string) $bimestre, ENT_QUOTES, 'UTF-8') ?></strong>
                            </li>
                            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-award me-2 text-primary"></i>Média Final:</span>
                                <span class="badge bg-primary rounded-pill"><?= htmlspecialchars((string) $mediaNota, ENT_QUOTES, 'UTF-8') ?></span>
                            </li>
                            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-x-circle me-2 text-danger"></i>Faltas:</span>
                                <strong><?= htmlspecialchars((string) $faltas, ENT_QUOTES, 'UTF-8') ?></strong>
                            </li>
                            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-check-lg me-2 text-success"></i>Presença:</span>
                                <strong><?= htmlspecialchars((string) $presenca, ENT_QUOTES, 'UTF-8') ?></strong>
                            </li>
                        </ul>
                    </div>

                    <div class="d-grid gap-2">
                        <a href="formulario.php" class="btn btn-primary py-2">
                            <i class="bi bi-plus-circle me-2"></i>Cadastrar outro aluno
                        </a>
                        <a href="paginaescolha.php" class="btn btn-outline-secondary py-2">
                            <i class="bi bi-arrow-left me-2"></i>Voltar ao painel
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="card card-custom bg-white p-4 text-center">
                    <div class="text-danger mb-2">
                        <i class="bi bi-exclamation-triangle-fill status-icon"></i>
                    </div>
                    <h3 class="fw-bold text-danger mb-2">Falha no Cadastro</h3>
                    <p class="text-muted"><?= htmlspecialchars($erro ?? 'Não foi possível salvar os dados.', ENT_QUOTES, 'UTF-8') ?></p>

                    <div class="d-grid gap-2">
                        <a href="javascript:history.back()" class="btn btn-primary py-2">
                            <i class="bi bi-arrow-left me-2"></i>Tentar novamente
                        </a>
                        <a href="paginaescolha.php" class="btn btn-outline-secondary py-2">
                            Voltar ao painel
                        </a>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

</body>
</html>
