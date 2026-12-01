<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Somente um professor autenticado pode usar a busca.
if (empty($_SESSION['cargo_id'])) {
    header('Location: pagina_inicial.php');
    exit;
}

// ---------- Conexão (usa o seu conexao.php + config.ini) ----------
// O conexao.php não imprime nada: em caso de falha, $erro_conexao explica o motivo.
require __DIR__ . '/conexao.php';

$erroConexao = '';
if (!($conn instanceof PDO)) {
    $erroConexao = $erro_conexao ?? 'Não foi possível conectar ao banco de dados.';
}

$bimestres = [];
$materias  = [];
$aviso     = '';

if ($erroConexao === '') {
    try {
        $bimestres = $conn->query(
            'SELECT DISTINCT bimestre FROM notasAlunoSalaMateria ORDER BY bimestre'
        )->fetchAll(PDO::FETCH_COLUMN);

        $materias = $conn->query(
            'SELECT id_sala_materia FROM sala_materia ORDER BY id_sala_materia'
        )->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log('Falha ao carregar opções de busca: ' . $e->getMessage());
        $aviso = 'Não foi possível carregar as opções do banco de dados.';
    }
}

$erro = $_GET['erro'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informação do aluno</title>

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
            transition: all 0.2s ease;
        }

        .btn-voltar:hover {
            background-color: #0369a1;
            transform: translateY(-1px);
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

        .full {
            grid-column: 1 / -1;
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
        <h2>Informação do aluno</h2>
        <a href="paginaescolha.php" class="btn-voltar">← Voltar</a>
    </div>

    <div class="content">
        <?php if ($erroConexao): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($erroConexao) ?></div>
        <?php endif; ?>
        <?php if ($erro): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>
        <?php if ($aviso): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($aviso) ?></div>
        <?php endif; ?>

        <div class="card">
            <h3>Buscar registro do aluno</h3>

            <form action="resultado.php" method="GET">
                <div class="form-grid">
                    <div class="form-field full">
                        <label for="aluno_id">ID do aluno</label>
                        <input type="text" id="aluno_id" name="aluno_id"
                               placeholder="Digite o ID do aluno" aria-label="id aluno" required>
                    </div>

                    <div class="form-field">
                        <label for="bimestre">Bimestre</label>
                        <?php if ($bimestres): ?>
                            <select id="bimestre" name="bimestre" aria-label="bimestre" required>
                                <option value="" disabled selected>Selecione o bimestre</option>
                                <?php foreach ($bimestres as $b): ?>
                                    <option value="<?= htmlspecialchars((string) $b) ?>"><?= htmlspecialchars((string) $b) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="number" id="bimestre" name="bimestre" min="1" max="4" step="1"
                                   placeholder="Ex.: 1" aria-label="bimestre" required>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="id_sala_materia">Matéria (ID)</label>
                        <?php if ($materias): ?>
                            <select id="id_sala_materia" name="id_sala_materia" aria-label="matéria (id)" required>
                                <option value="" disabled selected>Selecione a matéria</option>
                                <?php foreach ($materias as $m): ?>
                                    <option value="<?= htmlspecialchars((string) $m) ?>"><?= htmlspecialchars((string) $m) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="text" id="id_sala_materia" name="id_sala_materia"
                                   placeholder="Ex.: MAT000" aria-label="matéria (id)" required>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Buscar →</button>
                    <a href="paginaescolha.php" class="btn btn-secondary">Voltar</a>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>
