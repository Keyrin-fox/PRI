<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Somente um professor autenticado pode ver o resultado.
if (empty($_SESSION['cargo_id'])) {
    header('Location: pagina_inicial.php');
    exit;
}

// ---------- Conexão (usa o seu conexao.php + config.ini) ----------
require __DIR__ . '/conexao.php';

if (!($conn instanceof PDO)) {
    error_log('Falha na conexão em resultado.php: ' . ($erro_conexao ?? 'motivo desconhecido'));
    header('Location: buscar.php?erro=' . urlencode('Não foi possível conectar ao banco de dados.'));
    exit;
}

// ---------- 1. Dados recebidos da página de busca ----------
$alunoId  = trim((string) filter_input(INPUT_GET, 'aluno_id', FILTER_UNSAFE_RAW));
$bimestre = filter_input(INPUT_GET, 'bimestre', FILTER_VALIDATE_INT);
$materia  = trim((string) filter_input(INPUT_GET, 'id_sala_materia', FILTER_UNSAFE_RAW));

if (
    $alunoId === ''
    || $bimestre === false || $bimestre === null || $bimestre < 1 || $bimestre > 4
    || $materia === ''
) {
    header('Location: buscar.php?erro=' . urlencode('Preencha todos os campos.'));
    exit;
}

try {
    // ---------- 2. Registro do aluno ----------
    $st = $conn->prepare(
        'SELECT n.aluno_id, p.nome, n.bimestre, n.id_sala_materia,
                n.media AS media_nota, n.falta AS faltas, n.presenca,
                sm.ano AS ano_letivo, sm.curso, sm.professor_id
           FROM notasAlunoSalaMateria AS n
           LEFT JOIN pessoa AS p ON p.cargo_id = n.aluno_id
           LEFT JOIN sala_materia AS sm ON sm.id_sala_materia = n.id_sala_materia
          WHERE n.aluno_id = ? AND n.bimestre = ? AND n.id_sala_materia = ?'
    );
    $st->execute([$alunoId, $bimestre, $materia]);
    $registros = $st->fetchAll();

    if (!$registros) {
        header('Location: buscar.php?erro=' . urlencode('Nenhum registro encontrado para esse aluno, bimestre e matéria.'));
        exit;
    }

    // ---------- 3. Médias da sala (mesma matéria e bimestre) ----------
    $st = $conn->prepare(
        'SELECT AVG(media) AS nota, AVG(falta) AS faltas, AVG(presenca) AS presenca, COUNT(*) AS alunos
           FROM notasAlunoSalaMateria
          WHERE id_sala_materia = ? AND bimestre = ?'
    );
    $st->execute([$materia, $bimestre]);
    $sala = $st->fetch();
} catch (PDOException $e) {
    error_log('Erro na consulta de resultado: ' . $e->getMessage());
    header('Location: buscar.php?erro=' . urlencode('Erro ao consultar os dados. Tente novamente.'));
    exit;
}

// ---------- 4. Cálculos ----------
$aluno     = $registros[0];
$nota      = array_sum(array_column($registros, 'media_nota')) / count($registros);
$faltas    = (int) array_sum(array_column($registros, 'faltas'));
$presenca  = (int) array_sum(array_column($registros, 'presenca'));
$totalAulas = $faltas + $presenca;

$pctPresenca = $totalAulas > 0 ? round($presenca / $totalAulas * 100, 1) : 0;
$pctFaltas   = $totalAulas > 0 ? round($faltas / $totalAulas * 100, 1) : 0;

$mediaSalaNota   = $sala['nota']   !== null ? round((float) $sala['nota'], 1)   : 0;
$mediaSalaFaltas = $sala['faltas'] !== null ? round((float) $sala['faltas'], 1) : 0;
$qtdAlunosSala   = (int) $sala['alunos'];

// Média de faltas da sala em % (faltas / (faltas + presença))
$mediaSalaPresenca = $sala['presenca'] !== null ? (float) $sala['presenca'] : 0;
$totalSala = $mediaSalaFaltas + $mediaSalaPresenca;
$pctFaltasSala = $totalSala > 0 ? round($mediaSalaFaltas / $totalSala * 100, 1) : 0;

// ---------- 5. Dados que o JavaScript vai usar nos gráficos ----------
$dados = [
    'nota'          => round($nota, 1),
    'notaSala'      => $mediaSalaNota,
    'presenca'      => $presenca,
    'faltas'        => $faltas,
    'pctPresenca'   => $pctPresenca,
    'pctFaltas'     => $pctFaltas,
    'faltasSala'    => $mediaSalaFaltas,
    'pctFaltasSala' => $pctFaltasSala,
];

// Formata número no padrão brasileiro
function br($n, $d = 1) { return number_format((float) $n, $d, ',', '.'); }
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Informações do aluno</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body class="resultado">

    <div class="topo">
        <div class="titulo-pilula">Informações</div>
        <a class="voltar" href="buscar.php">&larr; Nova busca</a>
    </div>

    <p class="sub-info">
        <strong><?= htmlspecialchars($aluno['nome'] ?? '') ?></strong>
        <span>ID <?= htmlspecialchars($aluno['aluno_id']) ?></span>
        <span>Matéria <?= htmlspecialchars($aluno['id_sala_materia']) ?></span>
        <span>Bimestre <?= htmlspecialchars((string) $aluno['bimestre']) ?></span>
        <span>Curso <?= htmlspecialchars((string) ($aluno['curso'] ?? '-')) ?></span>
        <span>Ano letivo <?= htmlspecialchars((string) ($aluno['ano_letivo'] ?? '-')) ?></span>
    </p>

    <div class="resumo">
        <div class="card"><small>Nota do aluno</small><b><?= br($nota) ?></b></div>
        <div class="card"><small>Média da sala</small><b><?= br($mediaSalaNota) ?></b></div>
        <div class="card"><small>Faltas</small><b><?= $faltas ?></b></div>
        <div class="card"><small>Média de faltas da sala</small><b><?= br($mediaSalaFaltas) ?></b></div>
    </div>

    <div class="grade">
        <section class="grafico-box">
            <h2>notas por bimestre</h2>
            <div class="canvas-wrap"><canvas id="graficoNotas"></canvas></div>
        </section>

        <section class="grafico-box">
            <h2>faltas e presença por bimestre</h2>
            <?php if ($totalAulas > 0): ?>
                <div class="canvas-wrap"><canvas id="graficoPresenca"></canvas></div>
                <p class="media-sala">
                    Média de faltas da sala: <strong><?= br($pctFaltasSala) ?>%</strong>
                    (<?= $qtdAlunosSala ?> aluno<?= $qtdAlunosSala == 1 ? '' : 's' ?>)
                </p>
            <?php else: ?>
                <div class="vazio">Sem faltas ou presença registradas.</div>
            <?php endif; ?>
        </section>
    </div>

    <script>
        // Dados vindos do PHP/banco
        const dados = <?= json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        const pct = n => String(n).replace('.', ',') + '%';

        Chart.defaults.font.family = "'Open Sans', Arial, sans-serif";
        Chart.defaults.font.size = 14;

        // ---- Gráfico de barras: nota do aluno x média da sala ----
        new Chart(document.getElementById('graficoNotas'), {
            type: 'bar',
            data: {
                labels: ['Aluno', 'Média da sala'],
                datasets: [{
                    data: [dados.nota, dados.notaSala],
                    backgroundColor: ['#4c7ff7', '#ab8cf2'],
                    borderRadius: 24,
                    borderSkipped: false,
                    maxBarThickness: 160
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: c => ' Nota: ' + String(c.parsed.y).replace('.', ',') } }
                },
                scales: {
                    y: { beginAtZero: true, suggestedMax: 10, ticks: { font: { size: 16 } } },
                    x: { grid: { display: false }, ticks: { font: { size: 16 } } }
                }
            }
        });

        // ---- Gráfico de rosca: presença x faltas ----
        const elPresenca = document.getElementById('graficoPresenca');
        if (elPresenca) {
            new Chart(elPresenca, {
                type: 'doughnut',
                data: {
                    labels: ['Presença ' + pct(dados.pctPresenca), 'Faltas ' + pct(dados.pctFaltas)],
                    datasets: [{
                        data: [dados.presenca, dados.faltas],
                        backgroundColor: ['#4c7ff7', '#ef737f'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '50%',
                    plugins: {
                        legend: { position: 'bottom', labels: { font: { size: 16 }, padding: 18 } },
                        tooltip: { callbacks: { label: c => ' ' + c.parsed + ' aulas' } }
                    }
                }
            });
        }
    </script>
</body>
</html>
