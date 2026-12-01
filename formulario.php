<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Somente um professor autenticado pode abrir o formulário.
if (empty($_SESSION['cargo_id'])) {
    header('Location: pagina_inicial.php');
    exit;
}

$titulo_pagina = 'Página de inserir notas';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inserir dados do aluno</title>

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
        .form-field select,
        .form-field textarea {
            width: 100%;
            min-height: 40px;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.92rem;
            background: #ffffff;
            color: #1e293b;
        }

        .form-field textarea {
            min-height: 90px;
            resize: vertical;
        }

        .form-field input:focus,
        .form-field select:focus,
        .form-field textarea:focus {
            outline: 2px solid #7dd3fc;
            border-color: #0284c7;
        }

        .form-field .hint {
            display: block;
            margin-top: 6px;
            color: #64748b;
            font-size: 0.78rem;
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

        .quote {
            margin-top: 18px;
            text-align: center;
            color: #64748b;
            font-style: italic;
            font-size: 0.9rem;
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
        <h2>Inserir dados do aluno</h2>
        <a href="paginaescolha.php" class="btn-voltar">← Voltar</a>
    </div>

    <div class="content">
        <div class="card">
            <h3>Informação do aluno</h3>

            <form action="destinoForm.php" method="POST">
                <div class="form-grid">
                    <div class="form-field">
                        <label for="aluno_id">ID Aluno</label>
                        <input type="text" id="aluno_id" name="aluno_id" placeholder="Digite o ID do aluno. Ex.: 30300" required>
                        <span class="hint">O aluno precisa já estar cadastrado na tabela <strong>pessoa</strong>. Caso contrário, o cadastro será recusado.</span>
                    </div>

                    <div class="form-field">
                        <label for="nome">Nome do Aluno</label>
                        <input type="text" id="nome" name="nome" placeholder="Digite o nome do aluno" required>
                        <span class="hint">O nome vem do cadastro em <strong>pessoa</strong> e serve apenas para conferência.</span>
                    </div>

                    <div class="form-field">
                        <label for="ano">Ano Letivo</label>
                        <input type="number" id="ano" name="ano" step="1" min="0" placeholder="Ex.: 2026" required>
                    </div>

                    <div class="form-field">
                        <label for="curso">Curso</label>
                        <input type="text" id="curso" name="curso" placeholder="Ex.: Informática" required>
                    </div>

                    <div class="form-field">
                        <label for="id_sala_materia">ID Matéria/Sala</label>
                        <input type="text" id="id_sala_materia" name="id_sala_materia" placeholder="Ex.: MAT000" required>
                        <span class="hint">Se a matéria ainda não existir, ela será cadastrada automaticamente.</span>
                    </div>

                    <div class="form-field">
                        <label for="bimestre">Bimestre</label>
                        <input type="number" id="bimestre" name="bimestre" step="1" min="1" max="4" placeholder="Ex.: 1" required>
                    </div>

                    <div class="form-field">
                        <label for="media_nota">Nota</label>
                        <input type="number" id="media_nota" name="media_nota" step="0.1" min="0" max="10" placeholder="Digite a nota" required>
                    </div>

                    <div class="form-field">
                        <label for="faltas">Faltas</label>
                        <input type="number" id="faltas" name="faltas" step="1" min="0" placeholder="Digite o número de faltas" required>
                    </div>

                    <div class="form-field">
                        <label for="presenca">Presença</label>
                        <input type="number" id="presenca" name="presenca" step="1" min="0" placeholder="Digite em quantas aulas esteve presente" required>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Enviar</button>
                    <a href="paginaescolha.php" class="btn btn-secondary">Voltar</a>
                </div>
            </form>
        </div>

        <p class="quote">“O educador se eterniza em cada ser que educado”</p>
    </div>
</div>

</body>
</html>
