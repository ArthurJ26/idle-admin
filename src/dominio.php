<?php
declare(strict_types=1);

const STATUS_DENUNCIA = ['pendente' => 'Pendente', 'em_analise' => 'Em análise', 'encerrada' => 'Encerrada', 'arquivada' => 'Arquivada'];

function normStatus(?string $s): string { return isset(STATUS_DENUNCIA[$s ?? '']) ? $s : 'pendente'; }

/** Métricas do dashboard (classe MetricasDashboard do diagrama). */
function calcularMetricas(int $dias): array
{
    $f = db();
    $desde = (time() - $dias * 86400) * 1000;
    $den = $f->query('denuncias', [], 'timestamp', true, 1000);
    $porStatus = array_fill_keys(array_keys(STATUS_DENUNCIA), 0);
    $porMotivo = [];
    $noPeriodo = 0;
    foreach ($den as $d) {
        $porStatus[normStatus($d['status'] ?? null)]++;
        $m = $d['motivo'] ?? 'Outro motivo';
        $porMotivo[$m] = ($porMotivo[$m] ?? 0) + 1;
        if (($d['timestamp'] ?? 0) >= $desde) $noPeriodo++;
    }
    arsort($porMotivo);

    // ── Séries diárias: cadastros e acessos ──
    $dias_ = [];
    for ($i = $dias - 1; $i >= 0; $i--) $dias_[date('Y-m-d', time() - $i * 86400)] = 0;
    $cadPorDia = $acPorDia = $unicosPorDia = $dias_;
    $LIM = 5000;

    $novos = $f->query('usuarios', [['criadoEm', 'GREATER_THAN_OR_EQUAL', $desde]], 'criadoEm', false, $LIM);
    foreach ($novos as $u) { $d = date('Y-m-d', intdiv((int)$u['criadoEm'], 1000)); if (isset($cadPorDia[$d])) $cadPorDia[$d]++; }

    $acessos = $f->query('acessos', [['timestamp', 'GREATER_THAN_OR_EQUAL', $desde]], 'timestamp', false, $LIM);
    $vistos = [];
    foreach ($acessos as $a) {
        $t = intdiv((int)($a['timestamp'] ?? 0), 1000);
        $d = date('Y-m-d', $t);
        if (!isset($acPorDia[$d])) continue;
        $acPorDia[$d]++;
        $k = $d . '|' . ($a['uid'] ?? '');
        if (!isset($vistos[$k])) { $vistos[$k] = true; $unicosPorDia[$d]++; }
    }

    $online = 0;
    foreach ($f->presenca() as $p) if (($p['state'] ?? '') === 'online') $online++;

    return [
        'periodo' => $dias,
        'totalUsuarios' => $f->count('usuarios'),
        'novosCadastros' => $f->count('usuarios', [['criadoEm', 'GREATER_THAN_OR_EQUAL', $desde]]),
        'usuariosOnline' => $online,
        'totalDenuncias' => count($den),
        'denunciasNoPeriodo' => $noPeriodo,
        'porStatus' => $porStatus,
        'porMotivo' => $porMotivo,
        'cadastrosPorDia' => $cadPorDia,
        'acessosPorDia' => $acPorDia,
        'unicosPorDia' => $unicosPorDia,
        'totalAcessos' => count($acessos),
        'amostraLimitada' => count($acessos) >= $LIM || count($novos) >= $LIM,
        'suspensos' => $f->count('usuarios', [['statusConta', 'EQUAL', 'suspenso']]),
        'banidos' => $f->count('usuarios', [['statusConta', 'EQUAL', 'banido']]),
    ];
}

/** Registra a Penalidade e atualiza a conta do usuário. $tipo: suspensao|banimento|reativacao */
function aplicarPenalidade(array $admin, string $uid, string $tipo, string $motivo, int $dias = 0, ?string $denunciaId = null): void
{
    $f = db();
    $agora = (int)(microtime(true) * 1000);
    $f->add('penalidades', [
        'usuarioId' => $uid, 'tipo' => $tipo, 'motivo' => $motivo, 'duracaoDias' => $dias,
        'dataAplicacao' => $agora, 'adminId' => $admin['uid'], 'denunciaId' => $denunciaId ?? '',
    ]);
    $u = match ($tipo) {
        'suspensao' => ['statusConta' => 'suspenso', 'suspensoAte' => $agora + $dias * 86400000, 'motivoPenalidade' => $motivo],
        'banimento' => ['statusConta' => 'banido', 'suspensoAte' => 0, 'motivoPenalidade' => $motivo],
        'reativacao' => ['statusConta' => 'ativo', 'suspensoAte' => 0, 'motivoPenalidade' => ''],
        default => throw new InvalidArgumentException('Tipo de penalidade inválido'),
    };
    $f->update("usuarios/$uid", $u);
}

function csvSeguro($v): string
{
    $s = (string)$v;
    // evita injeção de fórmula ao abrir no Excel/Sheets
    if ($s !== '' && str_contains("=+-@\t\r", $s[0])) $s = "'" . $s;
    return $s;
}
function enviarCsv(string $nome, array $cabecalho, array $linhas): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nome . '"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, $cabecalho, ';');
    foreach ($linhas as $l) fputcsv($o, array_map('csvSeguro', $l), ';');
    exit;
}

/** Gráfico de barras em HTML/CSS puro. $serie: rótulo => valor. $fmt formata o rótulo do eixo. */
function graficoBarras(array $serie, string $unidade, callable $fmt, int $passoRotulo = 1): string
{
    $max = max(1, ...array_values($serie ?: [0]));
    $o = '<div class="chart" role="img" aria-label="' . h($unidade) . ', máximo ' . $max . '">';
    foreach ($serie as $k => $v)
        $o .= '<i style="height:' . max(2, round($v / $max * 100)) . '%" title="' . h($fmt($k) . ': ' . $v . ' ' . $unidade) . '"></i>';
    $o .= '</div><div class="chart-x">';
    $i = 0;
    foreach ($serie as $k => $v) { $o .= '<span>' . ($i % $passoRotulo === 0 ? h($fmt($k)) : '') . '</span>'; $i++; }
    return $o . '</div><div class="chart-max">máx. ' . $max . ' ' . h($unidade) . '</div>';
}
