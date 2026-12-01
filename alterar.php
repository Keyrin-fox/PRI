<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Somente um professor autenticado pode alterar notas.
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
    <title>Alteração de Aluno</title>
    <!-- Fonte moderna do Google Fonts -->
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
            max-width: 500px;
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
            text-align: center;
        }

        /* Mensagens de Alerta Estilizadas */
        .alert {
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 24px;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .alert-success {
            background-color: #f0fdf4;
            color: #15803d;
            border: 1px solid #bbf7d0;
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

        /* Botão Voltar (Azul Claro) */
        .btn-voltar {
            display: inline-block;
            width: 100%;
            padding: 12px 22px;
            background-color: #0284c7;
            color: #ffffff;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 4px 6px -1px rgba(2, 132, 199, 0.2);
        }

        .btn-voltar:hover {
            background-color: #0369a1;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h2>Alteração de Registro</h2>
    </div>

    <div class="content">
        <?php

        $alunoId         = trim((string) filter_input(INPUT_POST, 'aluno_id', FILTER_UNSAFE_RAW));
        $bimestre        = filter_input(INPUT_POST, 'bimestre', FILTER_VALIDATE_INT);
        $idSalaMateria   = trim((string) filter_input(INPUT_POST, 'id_sala_materia', FILTER_UNSAFE_RAW));
        $mediaNota       = filter_input(INPUT_POST, 'media_nota', FILTER_VALIDATE_FLOAT);
        $faltas          = filter_input(INPUT_POST, 'faltas', FILTER_VALIDATE_INT);
        $presenca        = filter_input(INPUT_POST, 'presenca', FILTER_VALIDATE_INT);

     
        $materiaOriginal = trim((string) filter_input(INPUT_POST, 'id_sala_materia_original', FILTER_UNSAFE_RAW));
        $bimestreOriginal = filter_input(INPUT_POST, 'bimestre_original', FILTER_VALIDATE_INT);

        if ($materiaOriginal === '') {
            $materiaOriginal = $idSalaMateria;
        }

        if ($bimestreOriginal === false || $bimestreOriginal === null) {
            $bimestreOriginal = $bimestre;
        }

        $erro = null;
        $result = false;
        $count = 0;

        if (
            $alunoId === ''
            || $bimestre === false || $bimestre === null || $bimestre < 1 || $bimestre > 4
            || $idSalaMateria === ''
            || $mediaNota === false || $mediaNota === null || $mediaNota < 0 || $mediaNota > 10
            || $faltas === false || $faltas === null || $faltas < 0
            || $presenca === false || $presenca === null || $presenca < 0
        ) {
            $erro = 'Preencha todos os campos com valores válidos.';
        }

        if ($erro === null) {
            // -----------------------------------------------------------------
            // Atualiza o registro no banco
            // -----------------------------------------------------------------
            require __DIR__ . '/conexao.php';

            if (!($conn instanceof PDO)) {
                error_log('Falha de conexão em alterar.php: ' . ($erro_conexao ?? 'motivo desconhecido'));
                $erro = 'Não foi possível conectar ao banco de dados.';
            } else {
                try {
                    $sql = 'UPDATE notasAlunoSalaMateria
                               SET id_sala_materia = ?,
                                   bimestre = ?,
                                   media = ?,
                                   falta = ?,
                                   presenca = ?
                             WHERE aluno_id = ?
                               AND id_sala_materia = ?
                               AND bimestre = ?';

                    $stmt = $conn->prepare($sql);
                    $result = $stmt->execute([
                        $idSalaMateria,
                        $bimestre,
                        $mediaNota,
                        $faltas,
                        $presenca,
                        $alunoId,
                        $materiaOriginal,
                        $bimestreOriginal,
                    ]);

                    $count = $stmt->rowCount();
                } catch (PDOException $e) {
                    if ($e->getCode() === '23505') {
                        $erro = 'Já existe uma nota para esse aluno, matéria e bimestre.';
                    } elseif ($e->getCode() === '23503') {
                        $erro = 'O aluno ou a matéria selecionada não existe no banco de dados.';
                    } else {
                        error_log('Erro ao alterar aluno: ' . $e->getMessage());
                        $erro = 'Não foi possível alterar o registro. Tente novamente.';
                    }
                }
            }
        }
        ?>

        <?php if ($erro !== null): ?>
            <div class="alert alert-danger">
                <strong>Erro ao alterar!</strong><br>
                <?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php elseif ($result && $count >= 1): ?>
            <div class="alert alert-success">
                <strong>Sucesso!</strong><br>
                Os dados do aluno <strong>#<?= htmlspecialchars($alunoId, ENT_QUOTES, 'UTF-8') ?></strong>
                foram atualizados.
            </div>
        <?php else: ?>
            <div class="alert alert-warning">
                <strong>Atenção!</strong><br>
                Nenhuma alteração foi realizada (o aluno não existe ou os dados são idênticos aos já cadastrados).
            </div>
        <?php endif; ?>

        <a href="visualizar_geral.php" class="btn-voltar">← Voltar para a Listagem Geral</a>
    </div>
</div>

</body>
</html>